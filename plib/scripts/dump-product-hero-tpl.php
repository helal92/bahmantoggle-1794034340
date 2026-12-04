<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product.css');
$keys = ['.hero_product{', '.hero_product .card{', '.hero-video{', '.hero_product .card .hero-video'];
foreach ($keys as $k) {
    $i = strpos($css, $k);
    echo "=== $k pos=$i ===\n";
    if ($i !== false) echo substr($css, $i, 700) . "\n\n";
}