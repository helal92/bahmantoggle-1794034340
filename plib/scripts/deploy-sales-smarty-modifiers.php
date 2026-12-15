<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$dest = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php';
$marker = 'bahmanSmartyModifiersRegistered';
$src = __DIR__ . '/../resources/config-sales-modifiers.php';

$data = file_get_contents($src);
if (!is_string($data) || strpos($data, $marker) === false) {
    echo "SRC_FAIL config.php\n";
    exit(1);
}

$tmp = '/tmp/bahman-config-sales-modifiers.php';
file_put_contents($tmp, $data);
$cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($dest) . ' 2>&1'));
$out = file_get_contents($dest);
$ok = is_string($out) && strpos($out, $marker) !== false && strlen($out) === strlen($data);
echo 'config.php cp=' . $cp . ' ok=' . ($ok ? '1' : '0') . ' bytes=' . (is_string($out) ? strlen($out) : 0) . "\n";
@unlink($tmp);

// Drop stale compiled sales template so Smarty recompiles with modifiers available.
$compileGlobs = [
    '/var/www/vhosts/bahman.ir/httpdocs/templates_c/*sales*',
];
foreach ($compileGlobs as $pattern) {
    foreach (glob($pattern) ?: [] as $file) {
        @unlink($file);
        echo 'unlink ' . basename($file) . "\n";
    }
}

if (!$ok) {
    exit(1);
}
echo "DONE\n";