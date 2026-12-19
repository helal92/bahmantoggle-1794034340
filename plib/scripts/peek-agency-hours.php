<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs';
$RELATIVE_PATH = $root . '/';
chdir($root);
require $root . '/ewcfg.php';

$info = $CONFIG['PRODUCTION_CONNECTION_INFO']['DB'] ?? null;
$mysqli = @new mysqli((string) $info['host'], (string) $info['user'], (string) $info['pass'], (string) $info['db'], (int) ($info['port'] ?? 3306));
if ($mysqli->connect_errno) {
    echo "DB_FAIL\n";
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$res = $mysqli->query("SELECT content_id, value FROM cms_content_field_values WHERE content_type_field_id=23 AND content_id IN (1851,1123,1166,1850,1900)");
while ($row = $res->fetch_assoc()) {
    echo 'id=' . $row['content_id'] . ' ' . $row['value'] . "\n";
}

$css = (string) file_get_contents($root . '/templates/bahman/assets/agency-cards.css');
echo 'css_md5=' . md5($css) . ' bytes=' . strlen($css) . "\n";
echo 'baseline_rule=' . substr_count($css, "align-items: baseline;") . "\n";
$pos = strpos($css, '.agency-info-list .agency-info-row {');
echo "row_snip=\n" . substr($css, $pos, 180) . "\n";
$pos = strpos($css, '.agency-info-list .agency-info-row__value {');
echo "value_snip=\n" . substr($css, $pos, 280) . "\n";
echo "DONE\n";
