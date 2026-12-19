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

$backup = '/tmp/bahman-spec-keys-backup-server-' . date('Ymd-His') . '.json';
$backupRows = [];
foreach ($rows as $row) {
    $backupRows[] = [
        'id' => (int) $row['id'],
        'parent_id' => (int) $row['parent_id'],
        'status' => (int) $row['status'],
        'group_title' => $row['group_title'],
        'raw' => $row['raw'],
    ];
}
$payload = json_encode($backupRows, JSON_UNESCAPED_UNICODE);
if ($payload === false || file_put_contents($backup, $payload) === false) {
    echo "BACKUP_FAIL\n";
    exit(1);
}
$check = json_decode((string) file_get_contents($backup), true);
if (!is_array($check) || count($check) !== count($rows)) {
    echo "BACKUP_VERIFY_FAIL\n";
    exit(1);
}
echo 'backup=' . $backup . ' bytes=' . filesize($backup) . ' rows=' . count($check) . "\n";
echo 'before_clusters groups=' . count($groupClusters) . ' labels=' . count($labelClusters) . "\n";
echo "changed_rows=$changedRows changed_groups=$changedGroups changed_labels=$changedLabels parse_fail=" . count($parseFail) . "\n";

$mysqli->begin_transaction();
$upGroup = $mysqli->prepare(
    "UPDATE cms_content_field_values SET value = ? WHERE content_id = ? AND content_type_field_id = ?"
);
$upRaw = $mysqli->prepare(
    "UPDATE cms_content_field_values SET value = ? WHERE content_id = ? AND content_type_field_id = ?"
);
if (!$upGroup || !$upRaw) {
    $mysqli->rollback();
    echo "PREPARE_FAIL\n";
    exit(1);
}
foreach ($updates as $u) {
    if ($u['group'] !== null) {
        $upGroup->bind_param('sii', $u['group'], $u['id'], $titleField);
        if (!$upGroup->execute() || $upGroup->affected_rows < 0) {
            $mysqli->rollback();
            echo "GROUP_UPDATE_FAIL {$u['id']}\n";
            exit(1);
        }
    }
    if ($u['raw'] !== null) {
        $upRaw->bind_param('sii', $u['raw'], $u['id'], $valueField);
        if (!$upRaw->execute()) {
            $mysqli->rollback();
            echo "RAW_UPDATE_FAIL {$u['id']}\n";
            exit(1);
        }
        $decoded = json_decode($u['raw'], true);
        if (!is_array($decoded)) {
            $mysqli->rollback();
            echo "RAW_VERIFY_FAIL {$u['id']}\n";
            exit(1);
        }
    }
}
$mysqli->commit();

try {
    [$rows2, $groupCounts2, $labelCounts2, $parseFail2] = spec_load_rows($mysqli, $titleField, $valueField);
    [, $groupClusters2] = spec_build_map($groupCounts2);
    [, $labelClusters2] = spec_build_map($labelCounts2);
    [, $changedRows2] = spec_plan($rows2, spec_build_map($groupCounts2)[0], spec_build_map($labelCounts2)[0]);
} catch (Throwable $e) {
    echo 'POST_CHECK_FAIL ' . $e->getMessage() . "\n";
    exit(1);
}

echo 'after_rows=' . count($rows2) . ' after_parse_fail=' . count($parseFail2) . "\n";
echo 'after_group_clusters=' . count($groupClusters2) . ' after_label_clusters=' . count($labelClusters2) . "\n";
echo "after_changed_rows=$changedRows2\n";
if (count($rows2) !== count($rows) || count($parseFail2) !== count($parseFail) || count($groupClusters2) !== 0 || count($labelClusters2) !== 0 || $changedRows2 !== 0) {
    echo "POST_CHECK_UNEXPECTED\n";
    exit(1);
}
echo "APPLIED\n";
