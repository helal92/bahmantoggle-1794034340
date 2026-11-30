<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$tplPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/showroom.tpl';
$tpl = file_get_contents($tplPath);

if (!preg_match('/(<section class="showroom-gallery-section"[\s\S]*?<\/section>\s*\n)/', $tpl, $m)) {
    echo "NO_GALLERY_BLOCK\n";
    exit(1);
}

$galleryBlock = $m[1];
$tpl = preg_replace('/\s*<section class="showroom-gallery-section"[\s\S]*?<\/section>\s*\n/', "\n", $tpl, 1);

$needle = "        </div>\n\n        <section class=\"showroom-products-section\"";
$insert = "        </div>\n\n" . $galleryBlock . "\n        <section class=\"showroom-products-section\"";
if (strpos($tpl, $needle) !== false && strpos($tpl, 'showroom-gallery-section') === strpos($tpl, $galleryBlock)) {
    // already only once after removal; insert before products
    if (strpos($tpl, "showroom-gallery-section") === false) {
        $tpl = str_replace($needle, $insert, $tpl);
    }
} elseif (strpos($tpl, $needle) !== false && strpos($tpl, 'id="showroomGallery"') === false) {
    $tpl = str_replace($needle, $insert, $tpl);
}

if (strpos($tpl, 'id="showroomGallery"') === false) {
    echo "INSERT_FAIL\n";
    exit(1);
}

$beforeProducts = strpos($tpl, 'showroom-gallery-section') < strpos($tpl, 'showroom-products-section');
$tmp = '/tmp/showroom.tpl.gallery-pos';
file_put_contents($tmp, $tpl);
shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($tplPath) . ' 2>&1');
echo ($beforeProducts ? "OK\n" : "ORDER_FAIL\n");