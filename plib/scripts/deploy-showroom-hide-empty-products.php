<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$dest = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/showroom.js';
$src = dirname(__DIR__) . '/assets/showroom.js';
foreach (glob('/usr/local/psa/var/modules/*/plib/assets/showroom.js') ?: [] as $c) {
    if (is_readable($c)) {
        $src = $c;
        break;
    }
}
if (!is_readable($src)) {
    echo "MISSING_JS\n";
    exit(1);
}
$tmp = '/tmp/showroom.js.hide-empty';
file_put_contents($tmp, file_get_contents($src));
shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($dest) . ' 2>&1');
$js = file_get_contents($dest);
echo (strpos($js, 'productsSection.hidden = true') !== false && strpos($js, 'productsEmpty.hidden = true') !== false ? "OK\n" : "FAIL\n");