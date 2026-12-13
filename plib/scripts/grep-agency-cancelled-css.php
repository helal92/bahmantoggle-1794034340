<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css');
foreach (['f3f3f3', 'fff4e8', 'accordion-item--cancelled', 'bottom-links--cancelled', 'agency-status-badge', '.accordion-item .left'] as $needle) {
    $i = 0;
    while (($p = strpos($css, $needle, $i)) !== false) {
        echo "\n=== {$needle} @ {$p} ===\n";
        echo substr($css, max(0, $p - 100), 500);
        echo "\n";
        $i = $p + 1;
    }
}