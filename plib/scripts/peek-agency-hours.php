<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs';
$RELATIVE_PATH = $root . '/';
chdir($root);
require $root . '/ewcfg.php';

function connectFromConfig(array $info): ?mysqli
{
    $host = (string) ($info['host'] ?? 'localhost');
    $user = (string) ($info['user'] ?? '');
    $pass = (string) ($info['pass'] ?? '');
    $db = (string) ($info['db'] ?? '');
    $port = (int) ($info['port'] ?? 3306);
    if ($user === '' || $db === '') {
        return null;
    }
    $mysqli = @new mysqli($host, $user, $pass, $db, $port > 0 ? $port : 3306);
    if ($mysqli->connect_errno) {
        return null;
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

$prod = $CONFIG['PRODUCTION_CONNECTION_INFO']['DB'] ?? null;
$local = $CONFIG['CONNECTION_INFO']['DB'] ?? null;
echo 'prod_db=' . (is_array($prod) ? (string) ($prod['db'] ?? '') : '') . "\n";
echo 'local_db=' . (is_array($local) ? (string) ($local['db'] ?? '') : '') . "\n";

$mysqli = is_array($prod) ? connectFromConfig($prod) : null;
$which = 'prod';
if (!$mysqli && is_array($local)) {
    $mysqli = connectFromConfig($local);
    $which = 'local';
}
if (!$mysqli) {
    echo "DB_FAIL\n";
    exit(1);
}
echo "connected={$which}\n";

function q(mysqli $db, string $sql): array
{
    $res = $db->query($sql);
    if (!$res) {
        echo 'SQL_FAIL ' . $db->error . "\n";
        exit(1);
    }
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

$types = q($mysqli, "SELECT id, `key`, title FROM cms_content_types WHERE `key` IN ('agency','details')");
echo 'types=' . json_encode($types, JSON_UNESCAPED_UNICODE) . "\n";

$agencyType = 0;
$detailsType = 0;
foreach ($types as $type) {
    if ($type['key'] === 'agency') {
        $agencyType = (int) $type['id'];
    }
    if ($type['key'] === 'details') {
        $detailsType = (int) $type['id'];
    }
}
if ($agencyType <= 0 || $detailsType <= 0) {
    echo "TYPE_MISS\n";
    exit(1);
}

$fields = q($mysqli, "SELECT id, content_type_id, `key`, title, field_type_id, status FROM cms_content_type_fields WHERE content_type_id IN ({$agencyType}, {$detailsType}) ORDER BY content_type_id, id");
echo 'fields=' . json_encode($fields, JSON_UNESCAPED_UNICODE) . "\n";

$detailsField = 0;
foreach ($fields as $field) {
    if ((int) $field['content_type_id'] === $agencyType && $field['key'] === 'agency_details') {
        $detailsField = (int) $field['id'];
    }
}
if ($detailsField <= 0) {
    echo "DETAILS_FIELD_MISS\n";
    exit(1);
}
echo "agency_details_field={$detailsField}\n";

$counts = q($mysqli, "SELECT c.status, COUNT(*) AS n FROM cms_contents c WHERE c.content_type_id={$agencyType} GROUP BY c.status");
echo 'agency_status=' . json_encode($counts, JSON_UNESCAPED_UNICODE) . "\n";

$missingField = q($mysqli, "SELECT COUNT(*) AS n FROM cms_contents c WHERE c.content_type_id={$agencyType} AND NOT EXISTS (SELECT 1 FROM cms_content_field_values v WHERE v.content_id=c.id AND v.content_type_field_id={$detailsField})");
echo 'agencies_without_details_field=' . ($missingField[0]['n'] ?? '?') . "\n";

$rows = q($mysqli, "SELECT v.content_id, v.status, v.value
FROM cms_content_field_values v
JOIN cms_contents c ON c.id = v.content_id
WHERE v.content_type_field_id={$detailsField} AND c.content_type_id={$agencyType}");
echo 'detail_rows=' . count($rows) . "\n";

$bad = 0;
$withHours = 0;
$maps = 0;
$items = 0;
$missingStatus = 0;
foreach ($rows as $row) {
    $decoded = json_decode((string) $row['value'], true);
    if (!is_array($decoded)) {
        $bad++;
        echo 'bad_json content_id=' . $row['content_id'] . "\n";
        continue;
    }
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            $bad++;
            continue;
        }
        $items++;
        if (!isset($item['status'])) {
            $missingStatus++;
        }
        $title = trim((string) ($item['title'] ?? ''));
        $title = rtrim($title, ":：");
        if ($title === 'ساعات کاری') {
            $withHours++;
        }
        $value = trim((string) ($item['value'] ?? ''));
        if ($value !== '' && preg_match('#^https?://#i', $value)) {
            $maps++;
        }
    }
}
echo "bad={$bad} items={$items} missing_status={$missingStatus} with_hours={$withHours} maps={$maps}\n";

$sample = q($mysqli, "SELECT c.id, t.value AS title, code.value AS code, LEFT(d.value, 500) AS details
FROM cms_contents c
JOIN cms_content_type_fields tf ON tf.content_type_id={$agencyType} AND tf.`key`='title'
JOIN cms_content_field_values t ON t.content_id=c.id AND t.content_type_field_id=tf.id
LEFT JOIN cms_content_type_fields cf ON cf.content_type_id={$agencyType} AND cf.`key`='code'
LEFT JOIN cms_content_field_values code ON code.content_id=c.id AND code.content_type_field_id=cf.id
LEFT JOIN cms_content_field_values d ON d.content_id=c.id AND d.content_type_field_id={$detailsField}
WHERE c.content_type_id={$agencyType} AND (t.value LIKE '%گیلانی%' OR code.value LIKE '%۱۱۸۴%' OR code.value LIKE '%1184%')
LIMIT 5");
echo 'sample=' . json_encode($sample, JSON_UNESCAPED_UNICODE) . "\n";

$css = (string) file_get_contents($root . '/templates/bahman/assets/agency-cards.css');
echo 'css_bytes=' . strlen($css) . ' baseline=' . (strpos($css, 'align-items: baseline') !== false ? '1' : '0') . ' preline=' . (strpos($css, 'white-space: pre-line') !== false ? '1' : '0') . "\n";
$tpl = (string) file_get_contents($root . '/templates/bahman/agency_accordion_item.tpl');
echo 'tpl_details=' . (strpos($tpl, 'agency_details') !== false ? '1' : '0') . "\n";
echo "DONE\n";
