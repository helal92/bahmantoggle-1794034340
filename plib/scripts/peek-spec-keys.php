<?php
declare(strict_types=1);

require __DIR__ . '/unify-spec-keys-lib.php';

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

try {
    $titleField = spec_field_id($mysqli, 'product_details', 'title');
    $valueField = spec_field_id($mysqli, 'product_details', 'value');
    [$rows, $groupCounts, $labelCounts, $parseFail] = spec_load_rows($mysqli, $titleField, $valueField);
    [$groupMap, $groupClusters] = spec_build_map($groupCounts);
    [$labelMap, $labelClusters] = spec_build_map($labelCounts);
    [$updates, $changedRows, $changedGroups, $changedLabels] = spec_plan($rows, $groupMap, $labelMap);
} catch (Throwable $e) {
    echo $e->getMessage() . "\n";
    exit(1);
}

echo 'title_field=' . $titleField . ' value_field=' . $valueField . "\n";
echo 'rows=' . count($rows) . ' parse_fail=' . count($parseFail) . "\n";
echo 'unique_groups=' . count($groupCounts) . ' unique_labels=' . count($labelCounts) . "\n";
echo 'group_clusters=' . count($groupClusters) . ' label_clusters=' . count($labelClusters) . "\n";
echo "changed_rows=$changedRows changed_groups=$changedGroups changed_labels=$changedLabels\n";
echo "parse_fail_ids:\n";
foreach ($parseFail as $f) {
    echo '  id=' . $f['id'] . ' parent=' . $f['parent_id'] . ' status=' . $f['status'] . ' err=' . $f['error'] . "\n";
}
echo "sample_groups:\n";
foreach (array_slice($groupClusters, 0, 12) as $c) {
    echo '  ' . $c['canonical'] . ' <= ' . implode(' | ', array_keys($c['variants'])) . "\n";
}
echo "sample_labels:\n";
foreach (array_slice($labelClusters, 0, 15) as $c) {
    echo '  ' . $c['canonical'] . "\n";
    foreach ($c['variants'] as $label => $count) {
        if ($label !== $c['canonical']) {
            echo "    - $label ($count)\n";
        }
    }
}

$planPath = '/tmp/bahman-spec-key-plan-server.json';
file_put_contents($planPath, json_encode([
    'group_clusters' => $groupClusters,
    'label_clusters' => $labelClusters,
    'changed_rows' => $changedRows,
    'changed_groups' => $changedGroups,
    'changed_labels' => $changedLabels,
    'parse_fail' => $parseFail,
], JSON_UNESCAPED_UNICODE));
echo 'plan=' . $planPath . ' bytes=' . filesize($planPath) . "\n";

$js = (string) file_get_contents($root . '/templates/bahman/assets/product-compare.js');
echo 'compare_js_sha=' . hash('sha256', $js) . ' bytes=' . strlen($js) . "\n";
echo 'normalize_has_zwnj=' . (str_contains($js, '200c') ? '1' : '0') . "\n";
echo "DRY_RUN\n";
