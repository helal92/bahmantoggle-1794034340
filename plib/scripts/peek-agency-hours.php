<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs';
$ew = (string) file_get_contents($root . '/ewcfg.php');
$lines = preg_split("/\r\n|\n|\r/", $ew) ?: [];
echo 'line_count=' . count($lines) . "\n";
foreach ($lines as $i => $line) {
    if (stripos($line, 'CONNECTIONS') === false && stripos($line, 'host') === false && stripos($line, '"db"') === false && stripos($line, "'db'") === false) {
        continue;
    }
    $safe = preg_replace('/([\'"])(?:\\\\.|(?!\1).)*\1/', '"***"', $line) ?? $line;
    echo ($i + 1) . ':' . $safe . "\n";
}

echo "--- nearby files ---\n";
foreach (glob($root . '/ewcfg*.php') ?: [] as $file) {
    echo basename($file) . ' bytes=' . filesize($file) . "\n";
}
foreach (glob($root . '/*.php') ?: [] as $file) {
    $base = basename($file);
    if (stripos($base, 'cfg') !== false || stripos($base, 'conn') !== false || stripos($base, 'db') !== false) {
        echo 'root ' . $base . "\n";
    }
}

$RELATIVE_PATH = $root . '/';
require $root . '/ewcfg.php';
echo 'after_require connections=' . (isset($CONNECTIONS) ? count($CONNECTIONS) : -1) . "\n";

// PHPMaker sometimes fills connections in a later include.
foreach (['ewcfg.php', 'autoload.php'] as $rel) {
    echo $rel . ' exists=' . (is_file($root . '/' . $rel) ? '1' : '0') . "\n";
}
echo "DONE\n";
