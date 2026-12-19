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

$res = $mysqli->query("SELECT v.content_id, c.status, v.value
FROM cms_content_field_values v
JOIN cms_contents c ON c.id = v.content_id
WHERE v.content_type_field_id=23 AND c.content_type_id=3");
if (!$res) {
    echo "SQL_FAIL\n";
    exit(1);
}

$bad = 0;
while ($row = $res->fetch_assoc()) {
    $raw = (string) $row['value'];
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $bad++;
        echo 'decode_fail id=' . $row['content_id'] . ' status=' . $row['status'] . ' len=' . strlen($raw) . ' head=' . substr($raw, 0, 180) . "\n";
        continue;
    }
    foreach ($decoded as $idx => $item) {
        if (!is_array($item)) {
            $bad++;
            echo 'non_array id=' . $row['content_id'] . ' idx=' . $idx . ' type=' . gettype($item) . ' raw=' . substr($raw, 0, 240) . "\n";
        }
    }
}
echo "bad={$bad}\n";

$cssPath = $root . '/templates/bahman/assets/agency-cards.css';
$css = (string) file_get_contents($cssPath);
echo 'css_bytes=' . strlen($css) . ' md5=' . md5($css) . "\n";
echo 'row_rule_count=' . substr_count($css, ".agency-info-list .agency-info-row {\n  display: flex;\n  flex-wrap: nowrap;\n  align-items: baseline;") . "\n";
echo 'value_rule_has_overflow=' . (strpos($css, "overflow-wrap: break-word;\n}") !== false ? '1' : '0') . "\n";
echo "DONE\n";
