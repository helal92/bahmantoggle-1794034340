<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/index.css');
foreach (['--feature-cols', 'feature_wrapper', 'grid-template-columns'] as $k) {
    echo "=== $k ===\n";
    $pos = 0; $n = 0;
    while (($p = strpos($css, $k, $pos)) !== false && $n < 8) {
        echo substr($css, max(0, $p - 80), 220) . "\n---\n";
        $pos = $p + strlen($k);
        $n++;
    }
}