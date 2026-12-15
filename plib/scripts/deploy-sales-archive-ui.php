<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

function deployFile(string $fm, string $user, string $src, string $dest, string $marker): bool
{
    $data = file_get_contents($src);
    if (!is_string($data) || strpos($data, $marker) === false) {
        echo 'SRC_FAIL ' . basename($dest) . "\n";
        return false;
    }
    $tmp = '/tmp/bahman-' . md5($dest) . '-' . basename($dest);
    file_put_contents($tmp, $data);
    $cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($dest) . ' 2>&1'));
    $out = file_get_contents($dest);
    $ok = is_string($out) && strpos($out, $marker) !== false && strlen($out) === strlen($data);
    echo basename($dest) . ' cp=' . $cp . ' ok=' . ($ok ? '1' : '0') . ' bytes=' . (is_string($out) ? strlen($out) : 0) . "\n";
    @unlink($tmp);
    return $ok;
}

$srcDir = __DIR__ . '/../resources/sales-archive-ui/';
$ok = deployFile($fm, $user, $srcDir . 'config.php', $root . '/config.php', 'bahmanSmartyModifiersRegistered')
    && deployFile($fm, $user, $srcDir . 'sales.tpl', $root . '/sales.tpl', 'persian_digits')
    && deployFile($fm, $user, $srcDir . 'circular.css', $root . '/assets/circular.css', 'sales-inactive-item__desc');

foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*sales*') ?: [] as $file) {
    @unlink($file);
    echo 'unlink ' . basename($file) . "\n";
}

// Drop FAST_MODE HTML cache if present.
foreach (['/tmp/bahman_sales_page_v4.html', '/var/tmp/bahman_sales_page_v4.html'] as $cacheFile) {
    if (is_file($cacheFile)) {
        @unlink($cacheFile);
        echo 'unlink cache ' . basename($cacheFile) . "\n";
    }
}

if (!$ok) {
    exit(1);
}
echo "DONE\n";