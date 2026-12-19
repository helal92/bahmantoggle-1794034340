<?php
declare(strict_types=1);

$cfgPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php';
$cfg = (string) file_get_contents($cfgPath);
echo 'cfg_bytes=' . strlen($cfg) . "\n";
echo 'has_any_status=' . (strpos($cfg, 'bahman_cms_load_contents_any_status') !== false ? '1' : '0') . "\n";
echo 'has_old_product_load=' . (strpos($cfg, "// Products with company for tab grouping") !== false ? '1' : '0') . "\n";
echo 'has_sort_fn=' . (strpos($cfg, 'function bahman_cms_sort_by_list_priority') !== false ? '1' : '0') . "\n";
echo 'has_normalize=' . (strpos($cfg, 'function bahman_cms_normalize_digits') !== false ? '1' : '0') . "\n";
echo 'has_out_link_card=' . (strpos($cfg, "'out_link'") !== false ? '1' : '0') . "\n";

$start = strpos($cfg, "case 'showroom':");
echo "showroom_case_pos=" . ($start === false ? '-1' : (string) $start) . "\n";
if ($start !== false) {
    echo "---- showroom snippet ----\n";
    echo substr($cfg, $start, 2800) . "\n";
    echo "---- end snippet ----\n";
}

$php = <<<'PHP'
<?php
$root = '/var/www/vhosts/bahman.ir/httpdocs';
require $root . '/libs/myconf.php';
// PHPMaker connection is in ewcfg via autoload when running site, but CLI can use mysql from env.
PHP;

// Field lookup via mysql client if credentials exist in a readable place is avoided.
// Use the site's own PHP bootstrap lightly.
$probe = '/tmp/bahman-out-link-probe.php';
file_put_contents($probe, <<<'PHP'
<?php
namespace PHPMaker2020\adoura_base_api;
chdir('/var/www/vhosts/bahman.ir/httpdocs');
include_once 'autoload.php';
$row = ExecuteRow("SELECT f.id, f.`key`, f.title FROM cms_content_type_fields f INNER JOIN cms_content_types t ON t.id = f.content_type_id WHERE t.`key` = 'product' AND f.`key` = 'out_link' LIMIT 1");
echo 'out_link_field=' . json_encode($row, JSON_UNESCAPED_UNICODE) . "\n";
$vals = ExecuteRows("SELECT c.id, c.status, v.value FROM cms_content_field_values v INNER JOIN cms_content_type_fields f ON f.id = v.content_type_field_id INNER JOIN cms_contents c ON c.id = v.content_id WHERE f.`key` = 'out_link' AND v.status = '1' AND IFNULL(v.value, '') <> '' LIMIT 8");
echo 'out_link_values=' . json_encode($vals, JSON_UNESCAPED_UNICODE) . "\n";
$st = ExecuteRows("SELECT c.status, COUNT(*) AS n FROM cms_contents c INNER JOIN cms_content_types t ON t.id = c.content_type_id WHERE t.`key` = 'product' GROUP BY c.status");
echo 'product_status=' . json_encode($st, JSON_UNESCAPED_UNICODE) . "\n";
$cs = ExecuteRows("SELECT c.status, COUNT(*) AS n FROM cms_contents c INNER JOIN cms_content_types t ON t.id = c.content_type_id WHERE t.`key` = 'company' GROUP BY c.status");
echo 'company_status=' . json_encode($cs, JSON_UNESCAPED_UNICODE) . "\n";
PHP
);
$phpBin = is_file('/opt/plesk/php/8.3/bin/php') ? '/opt/plesk/php/8.3/bin/php' : 'php';
echo shell_exec(escapeshellarg($phpBin) . ' ' . escapeshellarg($probe) . ' 2>&1');
@unlink($probe);
echo "DONE\n";