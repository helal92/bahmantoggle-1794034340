<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$path = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php';
$cfg = file_get_contents($path);
$good = "                    'link360' => (trim((string) (\$values['360_link'] ?? '')) !== '') ? trim((string) (\$values['360_link'] ?? '')) : null,";
$cfg = preg_replace(
    "/\s*'link360' =>[^\n]+\n/",
    "\n" . $good . "\n",
    $cfg,
    1
);
if (strpos($cfg, "'link360' => (trim") === false) {
    echo "FIX_FAIL\n";
    exit(1);
}
$tmp = '/tmp/config.php.link360-fix';
file_put_contents($tmp, $cfg);
shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($path) . ' 2>&1');
echo "OK\n";