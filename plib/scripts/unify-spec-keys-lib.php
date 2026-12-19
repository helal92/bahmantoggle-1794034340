<?php
declare(strict_types=1);

function spec_ortho(string $s): string
{
    $s = str_replace(
        ['ي', 'ى', 'ك', 'ة', 'ۀ', 'ؤ', 'إ', 'أ', 'ٱ', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        ['ی', 'ی', 'ک', 'ه', 'ه', 'و', 'ا', 'ا', 'ا', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        $s
    );
    $s = preg_replace('/[\x{200C}\x{200D}\x{200E}\x{200F}\x{00A0}\x{0640}]/u', '', $s) ?? $s;
    $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s;
    $s = mb_strtolower($s, 'UTF-8');
    $s = preg_replace('/[×✕✖ｘ*]/u', 'x', $s) ?? $s;
    $s = preg_replace('/(?<!\d)[.\/]|[.\/](?!\d)/u', '', $s) ?? $s;
    $s = preg_replace('/[:：،,;؛\\\\|_+\-–—()（）\[\]{}«»"\'`]+/u', '', $s) ?? $s;
    $s = preg_replace('/\s+/u', '', $s) ?? $s;
    return $s;
}

function spec_arabic_penalty(string $s): int
{
    return preg_match_all('/[يكةى]/u', $s) ?: 0;
}

function spec_is_metric(string $value): bool
{
    $v = trim($value);
    if ($v === '') {
        return false;
    }
    if (mb_strlen($v) <= 48 && preg_match('/[0-9۰-۹]/u', $v)) {
        return true;
    }
    return (bool) preg_match('/^(دارد|ندارد|بله|خیر|yes|no)$/iu', $v);
}

function spec_is_checklist(array $features): bool
{
    if ($features === []) {
        return false;
    }
    $metric = 0;
    $check = 0;
    foreach ($features as $fe) {
        if (!is_array($fe)) {
            continue;
        }
        $v = trim((string) ($fe['value'] ?? ''));
        if ($v === '' || !spec_is_metric($v)) {
            $check++;
        } else {
            $metric++;
        }
    }
    return $check >= $metric;
}

function spec_pick_canonical(array $counts): string
{
    $best = null;
    $bestScore = null;
    foreach ($counts as $label => $count) {
        $label = trim((string) $label);
        $score = [
            spec_arabic_penalty($label),
            -$count,
            preg_match('/\s{2,}/u', $label) ? 1 : 0,
            $label,
        ];
        if ($bestScore === null || $score < $bestScore) {
            $bestScore = $score;
            $best = $label;
        }
    }
    return (string) $best;
}

function spec_field_id(mysqli $db, string $type, string $key): int
{
    $sql = "SELECT f.id FROM cms_content_type_fields f
            INNER JOIN cms_content_types t ON t.id = f.content_type_id
            WHERE t.`key` = ? AND f.`key` = ? LIMIT 1";
    $st = $db->prepare($sql);
    $st->bind_param('ss', $type, $key);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) {
        throw new RuntimeException("FIELD_MISS $type.$key");
    }
    return (int) $row['id'];
}

function spec_build_map(array $counts): array
{
    $buckets = [];
    foreach ($counts as $label => $count) {
        $key = spec_ortho((string) $label);
        if ($key === '') {
            continue;
        }
        $buckets[$key][$label] = $count;
    }
    $map = [];
    $clusters = [];
    foreach ($buckets as $items) {
        if (count($items) < 2) {
            continue;
        }
        $canonical = spec_pick_canonical($items);
        $clusters[] = ['canonical' => $canonical, 'variants' => $items];
        foreach ($items as $label => $count) {
            if ($label !== $canonical) {
                $map[$label] = $canonical;
            }
        }
    }
    usort($clusters, static function ($a, $b) {
        return array_sum($b['variants']) <=> array_sum($a['variants']);
    });
    return [$map, $clusters];
}

function spec_load_rows(mysqli $mysqli, int $titleField, int $valueField): array
{
    $res = $mysqli->query(
        "SELECT d.id, d.parent_id, d.status,
                gt.value AS group_title, gv.value AS raw
         FROM cms_contents d
         LEFT JOIN cms_content_field_values gt
           ON gt.content_id = d.id AND gt.content_type_field_id = {$titleField}
         LEFT JOIN cms_content_field_values gv
           ON gv.content_id = d.id AND gv.content_type_field_id = {$valueField}
         WHERE d.content_type_id = (SELECT id FROM cms_content_types WHERE `key` = 'product_details' LIMIT 1)"
    );
    if (!$res) {
        throw new RuntimeException('QUERY_FAIL');
    }
    $rows = [];
    $groupCounts = [];
    $labelCounts = [];
    $parseFail = [];
    while ($row = $res->fetch_assoc()) {
        $g = trim((string) ($row['group_title'] ?? ''));
        if ($g !== '') {
            $groupCounts[$g] = ($groupCounts[$g] ?? 0) + 1;
        }
        $features = json_decode((string) ($row['raw'] ?? ''), true);
        if (!is_array($features)) {
            $parseFail[] = [
                'id' => (int) $row['id'],
                'parent_id' => (int) $row['parent_id'],
                'status' => (int) $row['status'],
                'error' => json_last_error_msg(),
            ];
            $row['_features'] = null;
            $rows[] = $row;
            continue;
        }
        $row['_features'] = $features;
        $rows[] = $row;
        $checklist = spec_is_checklist($features);
        foreach ($features as $fe) {
            if (!is_array($fe)) {
                continue;
            }
            $title = trim((string) ($fe['title'] ?? ''));
            $value = trim((string) ($fe['value'] ?? ''));
            if ($title !== '') {
                $labelCounts[$title] = ($labelCounts[$title] ?? 0) + 1;
            }
            if ($checklist && $value !== '') {
                $labelCounts[$value] = ($labelCounts[$value] ?? 0) + 1;
            }
        }
    }
    return [$rows, $groupCounts, $labelCounts, $parseFail];
}

function spec_plan(array $rows, array $groupMap, array $labelMap): array
{
    $changedRows = 0;
    $changedGroups = 0;
    $changedLabels = 0;
    $updates = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $group = trim((string) ($row['group_title'] ?? ''));
        $newGroup = $groupMap[$group] ?? $group;
        $features = $row['_features'];
        $newRaw = null;
        $rowChanged = false;
        if (is_array($features)) {
            $checklist = spec_is_checklist($features);
            $next = [];
            $labelChanged = false;
            foreach ($features as $fe) {
                if (!is_array($fe)) {
                    $next[] = $fe;
                    continue;
                }
                $title = trim((string) ($fe['title'] ?? ''));
                $value = trim((string) ($fe['value'] ?? ''));
                if ($title !== '' && isset($labelMap[$title])) {
                    $fe['title'] = $labelMap[$title];
                    $changedLabels++;
                    $labelChanged = true;
                }
                if ($checklist && $value !== '' && isset($labelMap[$value])) {
                    $fe['value'] = $labelMap[$value];
                    $changedLabels++;
                    $labelChanged = true;
                }
                $next[] = $fe;
            }
            if ($labelChanged) {
                $newRaw = json_encode($next, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($newRaw === false) {
                    throw new RuntimeException("JSON_FAIL $id");
                }
                $rowChanged = true;
            }
        }
        if ($newGroup !== $group) {
            $changedGroups++;
            $rowChanged = true;
        }
        if ($rowChanged) {
            $changedRows++;
            $updates[] = [
                'id' => $id,
                'group' => $newGroup !== $group ? $newGroup : null,
                'raw' => $newRaw,
            ];
        }
    }
    return [$updates, $changedRows, $changedGroups, $changedLabels];
}
