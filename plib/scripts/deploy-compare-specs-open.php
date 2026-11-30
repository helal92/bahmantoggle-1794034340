<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
$jsSrc = dirname(__DIR__) . '/assets/product-compare.js';
foreach (glob('/usr/local/psa/var/modules/*/plib/assets/product-compare.js') ?: [] as $c) {
    if (is_readable($c)) {
        $jsSrc = $c;
        break;
    }
}
if (!is_readable($jsSrc)) {
    echo "MISSING_JS\n";
    exit(1);
}
$dest = $root . '/assets/product-compare.js';
$tmp = '/tmp/product-compare.js.specs-open';
file_put_contents($tmp, file_get_contents($jsSrc));
shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($dest) . ' 2>&1');
$js = file_get_contents($dest);
$ok =
    strpos($js, 'مشاهده مقایسه') !== false
    && strpos($js, 'addCurrent(fromBtn)') !== false
    && strpos($js, 'btn.textContent = "مقایسه"') !== false;
echo ($ok ? "OK\n" : "VERIFY_FAIL\n");