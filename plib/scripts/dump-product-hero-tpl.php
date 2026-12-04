<?php
$tpl = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/show_product.tpl');
$p = strpos($tpl, 'hero_product');
echo substr($tpl, max(0, $p - 200), 3500);
echo "\n===== CSS box =====\n";
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product.css');
foreach (['.hero_product .card .box', '.hero_product .box', 'hero-caption'] as $k) {
    $pos = 0; $n = 0;
    while (($i = strpos($css, $k, $pos)) !== false && $n < 3) {
        echo substr($css, $i, 500) . "\n---\n";
        $pos = $i + strlen($k);
        $n++;
    }
}