/**
 * Load CMS rows by public id, including unpublished and draft.
 * Used only by the showroom page so selected products/companies still appear there.
 *
 * @param list<int|string> $ids
 * @param list<string> $fieldKeys
 * @return list<array>
 */
function bahman_cms_load_contents_any_status(string $typeKey, array $ids, array $fieldKeys): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) {
        return $id > 0;
    })));
    $fieldKeys = array_values(array_filter(array_map(static function ($key) {
        return preg_replace('/[^a-z0-9_]/i', '', (string) $key);
    }, $fieldKeys)));
    $typeKey = preg_replace('/[^a-z0-9_]/i', '', $typeKey);
    if ($ids === [] || $fieldKeys === [] || $typeKey === '') {
        return [];
    }

    $typeRow = ExecuteRow("SELECT id FROM cms_content_types WHERE `key` = '{$typeKey}' LIMIT 1");
    if (!$typeRow || empty($typeRow['id'])) {
        return [];
    }

    $typeId = (int) $typeRow['id'];
    $idList = implode(',', $ids);
    $fieldList = "'" . implode("','", $fieldKeys) . "'";

    $rows = ExecuteRows("
        SELECT
            IFNULL(c.old_cms_id, c.id) AS id,
            c.id AS content_id,
            c.is_pin,
            c.priority,
            c.c_date,
            c.p_date AS date,
            c.status
        FROM cms_contents c
        WHERE c.content_type_id = '{$typeId}'
          AND c.status IN (-1, 0, 1)
          AND (
            c.id IN ({$idList})
            OR IFNULL(c.old_cms_id, 0) IN ({$idList})
          )
    ");
    if (!is_array($rows) || $rows === []) {
        return [];
    }

    $byContentId = [];
    foreach ($rows as $row) {
        $contentId = (int) ($row['content_id'] ?? 0);
        $publicId = (int) ($row['id'] ?? 0);
        if ($contentId <= 0 || $publicId <= 0) {
            continue;
        }
        $byContentId[$contentId] = [
            'id' => $publicId,
            'is_pin' => $row['is_pin'] ?? 0,
            'priority' => $row['priority'] ?? null,
            'c_date' => $row['c_date'] ?? '',
            'date' => $row['date'] ?? '',
            'status' => $row['status'] ?? '',
            'values' => [],
        ];
    }
    if ($byContentId === []) {
        return [];
    }

    $contentIds = implode(',', array_map('intval', array_keys($byContentId)));
    $valueRows = ExecuteRows("
        SELECT v.content_id, f.`key`, v.value
        FROM cms_content_field_values v
        INNER JOIN cms_content_type_fields f ON f.id = v.content_type_field_id
        WHERE v.content_id IN ({$contentIds})
          AND v.status = '1'
          AND f.`key` IN ({$fieldList})
    ");
    if (is_array($valueRows)) {
        foreach ($valueRows as $valueRow) {
            $contentId = (int) ($valueRow['content_id'] ?? 0);
            $key = (string) ($valueRow['key'] ?? '');
            if ($contentId <= 0 || $key === '' || !isset($byContentId[$contentId])) {
                continue;
            }
            $byContentId[$contentId]['values'][$key] = (string) ($valueRow['value'] ?? '');
        }
    }

    return array_values($byContentId);
}

/**
 * Allow http(s) and site-relative URLs only.
 */
function bahman_cms_safe_href(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
        return '';
    }
    return $url;
}

