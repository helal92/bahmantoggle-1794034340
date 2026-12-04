<?php
foreach ([
    '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product-hero.css',
    '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/hero-media-fix.css',
] as $f) {
    echo "===== $f =====\n";
    echo file_get_contents($f);
    echo "\n";
}