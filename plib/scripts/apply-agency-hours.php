<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs';
$RELATIVE_PATH = $root . '/';
chdir($root);
require $root . '/ewcfg.php';

$info = $CONFIG['PRODUCTION_CONNECTION_INFO']['DB'] ?? null;
if (!is_array($info)) {
    echo "DB_CONF_MISS\n";
    exit(1);
}
$mysqli = @new mysqli((string) $info['host'], (string) $info['user'], (string) $info['pass'], (string) $info['db'], (int) ($info['port'] ?? 3306));
if ($mysqli->connect_errno) {
    echo "DB_FAIL\n";
    exit(1);
}
$mysqli->set_charset('utf8mb4');

function fail(string $msg): void
{
    echo $msg . "\n";
    exit(1);
}

$hoursTitle = 'ساعات کاری:';
$hoursValue = "شنبه تا چهارشنبه: ۸:۰۰ الی ۱۷:۰۰\nپنجشنبه: ۸:۰۰ الی ۱۳:۰۰";

$res = $mysqli->query("SELECT v.content_id, v.value
FROM cms_content_field_values v
JOIN cms_contents c ON c.id = v.content_id
WHERE v.content_type_field_id=23 AND c.content_type_id=3
ORDER BY v.content_id");
if (!$res) {
    fail('SQL_FAIL');
}

$rows = [];
while ($row = $res->fetch_assoc()) {
    $rows[] = $row;
}
echo 'rows=' . count($rows) . "\n";
if (count($rows) !== 229) {
    fail('UNEXPECTED_ROW_COUNT');
}

$stamp = date('Ymd-His');
$backupDir = '/root/bahman-agency-hours-backup-' . $stamp;
if (!mkdir($backupDir, 0700) && !is_dir($backupDir)) {
    fail('BACKUP_DIR_FAIL');
}
$backupJson = $backupDir . '/agency-details.json';
$backupPayload = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($backupPayload === false || file_put_contents($backupJson, $backupPayload) === false) {
    fail('BACKUP_WRITE_FAIL');
}
$backupCheck = json_decode((string) file_get_contents($backupJson), true);
if (!is_array($backupCheck) || count($backupCheck) !== 229) {
    fail('BACKUP_VERIFY_FAIL');
}
echo 'backup=' . $backupJson . ' bytes=' . filesize($backupJson) . "\n";

$cssPath = $root . '/templates/bahman/assets/agency-cards.css';
$css = (string) file_get_contents($cssPath);
if ($css === '' || md5($css) !== '7ac2ac4d33dd9dd362b3002b1e5bb5b2') {
    fail('CSS_UNEXPECTED ' . md5($css) . ' bytes=' . strlen($css));
}
if (file_put_contents($backupDir . '/agency-cards.css', $css) === false) {
    fail('CSS_BACKUP_FAIL');
}

$oldRow = ".agency-info-list .agency-info-row {\n  display: flex;\n  flex-wrap: nowrap;\n  align-items: baseline;";
$newRow = ".agency-info-list .agency-info-row {\n  display: flex;\n  flex-wrap: nowrap;\n  align-items: flex-start;";
$oldValue = "  overflow-wrap: break-word;\n}";
$newValue = "  overflow-wrap: break-word;\n  white-space: pre-line;\n}";
if (substr_count($css, $oldRow) !== 1 || substr_count($css, $oldValue) !== 1) {
    fail('CSS_ANCHOR_MISS');
}
$cssNext = str_replace($oldRow, $newRow, $css);
$cssNext = str_replace($oldValue, $newValue, $cssNext);
if (strpos($cssNext, 'white-space: pre-line;') === false || strpos($cssNext, $newRow) === false) {
    fail('CSS_PATCH_FAIL');
}

$prepared = [];
$mapsBefore = 0;
$intsBefore = 0;
foreach ($rows as $row) {
    $decoded = json_decode((string) $row['value'], true);
    if (!is_array($decoded)) {
        fail('BAD_JSON ' . $row['content_id']);
    }
    $original = $decoded;
    foreach ($decoded as $item) {
        if (is_int($item)) {
            $intsBefore++;
        }
        if (is_array($item)) {
            $value = trim((string) ($item['value'] ?? ''));
            if ($value !== '' && preg_match('#^https?://#i', $value)) {
                $mapsBefore++;
            }
        }
    }

    $hasHours = false;
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = rtrim(trim((string) ($item['title'] ?? '')), ":：");
        if ($title === 'ساعات کاری') {
            $hasHours = true;
            break;
        }
    }
    if ($hasHours) {
        fail('HOURS_ALREADY ' . $row['content_id']);
    }

    $insertAt = count($decoded);
    foreach ($decoded as $i => $item) {
        if (!is_array($item)) {
            continue;
        }
        $value = trim((string) ($item['value'] ?? ''));
        if ($value !== '' && preg_match('#^https?://#i', $value)) {
            $insertAt = $i;
            break;
        }
    }
    if ($insertAt === count($decoded)) {
        while ($insertAt > 0 && !is_array($decoded[$insertAt - 1])) {
            $insertAt--;
        }
    }
    array_splice($decoded, $insertAt, 0, [[
        'title' => $hoursTitle,
        'value' => $hoursValue,
        'status' => 1,
    ]]);

    $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        fail('ENCODE_FAIL ' . $row['content_id']);
    }
    $round = json_decode($encoded, true);
    if (!is_array($round)) {
        fail('ROUNDTRIP_FAIL ' . $row['content_id']);
    }
    $withoutHours = [];
    $hoursSeen = 0;
    foreach ($round as $item) {
        if (is_array($item) && (($item['title'] ?? '') === $hoursTitle) && (($item['value'] ?? '') === $hoursValue)) {
            $hoursSeen++;
            continue;
        }
        $withoutHours[] = $item;
    }
    if ($hoursSeen !== 1 || $withoutHours !== $original) {
        fail('DATA_DRIFT ' . $row['content_id']);
    }
    $prepared[] = [
        'content_id' => (int) $row['content_id'],
        'value' => $encoded,
    ];
}
echo "prepared=" . count($prepared) . " maps_before={$mapsBefore} ints_before={$intsBefore}\n";
if ($mapsBefore !== 214 || $intsBefore !== 5) {
    fail('PRECHECK_COUNTS');
}

$mysqli->begin_transaction();
$stmt = $mysqli->prepare('UPDATE cms_content_field_values SET value=? WHERE content_id=? AND content_type_field_id=23');
if (!$stmt) {
    $mysqli->rollback();
    fail('PREPARE_FAIL');
}
foreach ($prepared as $item) {
    $stmt->bind_param('si', $item['value'], $item['content_id']);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) {
        $mysqli->rollback();
        fail('UPDATE_FAIL ' . $item['content_id'] . ' affected=' . $stmt->affected_rows);
    }
}

$field = $mysqli->query("SELECT field_type_id FROM cms_content_type_fields WHERE id=26 AND content_type_id=12 AND `key`='value'");
$fieldRow = $field ? $field->fetch_assoc() : null;
if (!$fieldRow || (string) $fieldRow['field_type_id'] !== '4') {
    $mysqli->rollback();
    fail('VALUE_FIELD_UNEXPECTED');
}
if (!$mysqli->query("UPDATE cms_content_type_fields SET field_type_id=5 WHERE id=26 AND content_type_id=12 AND `key`='value' AND field_type_id=4") || $mysqli->affected_rows !== 1) {
    $mysqli->rollback();
    fail('VALUE_FIELD_UPDATE_FAIL');
}
$mysqli->commit();
echo "db_committed=1\n";

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$tmpCss = '/tmp/bahman-agency-cards-hours.css';
file_put_contents($tmpCss, $cssNext);
$cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath) . ' 2>&1'));
echo 'css_cp=' . $cp . "\n";
$cssOut = (string) file_get_contents($cssPath);
$cssOk = strpos($cssOut, 'white-space: pre-line;') !== false
    && strpos($cssOut, 'align-items: flex-start;') !== false
    && strpos($cssOut, $oldRow) === false;
echo 'css_ok=' . ($cssOk ? '1' : '0') . ' bytes=' . strlen($cssOut) . "\n";
@unlink($tmpCss);
if (!$cssOk) {
    fail('CSS_VERIFY_FAIL');
}

$check = $mysqli->query("SELECT content_id, value FROM cms_content_field_values WHERE content_type_field_id=23");
$hours = 0;
$mapsAfter = 0;
$intsAfter = 0;
$badAfter = 0;
$total = 0;
while ($row = $check->fetch_assoc()) {
    $total++;
    $decoded = json_decode((string) $row['value'], true);
    if (!is_array($decoded)) {
        $badAfter++;
        continue;
    }
    $seen = 0;
    foreach ($decoded as $item) {
        if (is_int($item)) {
            $intsAfter++;
        }
        if (!is_array($item)) {
            continue;
        }
        if (($item['title'] ?? '') === $hoursTitle && ($item['value'] ?? '') === $hoursValue && (int) ($item['status'] ?? 0) === 1) {
            $seen++;
        }
        $value = trim((string) ($item['value'] ?? ''));
        if ($value !== '' && preg_match('#^https?://#i', $value)) {
            $mapsAfter++;
        }
    }
    if ($seen === 1) {
        $hours++;
    }
}
$type = $mysqli->query("SELECT field_type_id FROM cms_content_type_fields WHERE id=26")->fetch_assoc();
echo "after total={$total} hours={$hours} maps={$mapsAfter} ints={$intsAfter} bad={$badAfter} value_field_type=" . ($type['field_type_id'] ?? '') . "\n";

$sample = $mysqli->query("SELECT value FROM cms_content_field_values WHERE content_id=1895 AND content_type_field_id=23")->fetch_assoc();
echo 'sample_1895=' . ($sample['value'] ?? '') . "\n";

$page = trim((string) shell_exec('curl -sk --max-time 40 -A "Mozilla/5.0" -H "Host: bahman.ir" "https://172.20.14.76/branch?keyword=%DB%B1%DB%B1%DB%B8%DB%B4&_=' . time() . '"'));
echo 'page_len=' . strlen($page) . "\n";
echo 'fatal=' . (stripos($page, 'Fatal error') !== false ? '1' : '0') . "\n";
echo 'page_hours=' . substr_count($page, 'ساعات کاری:') . "\n";
echo 'page_gilani=' . (strpos($page, 'رضا گیلانی') !== false ? '1' : '0') . "\n";
echo 'page_hour_text=' . (strpos($page, 'شنبه تا چهارشنبه: ۸:۰۰ الی ۱۷:۰۰') !== false ? '1' : '0') . "\n";

if ($total !== 229 || $hours !== 229 || $mapsAfter !== 214 || $intsAfter !== 5 || $badAfter !== 0) {
    fail('POSTCHECK_FAIL');
}
echo "DONE\n";
