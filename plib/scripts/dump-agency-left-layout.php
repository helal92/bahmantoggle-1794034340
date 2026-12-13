<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css');
$keys = [
    '.left::after',
    'bottom-links',
    'accordion-item.open',
    'accordion-item--cancelled',
    'justify-content',
    'order:',
    'flex-grow',
    'box_score',
];
foreach ($keys as $k) {
    if (preg_match_all('/[^\n]{0,60}' . preg_quote($k, '/') . '[^\n]*\n(?:[^\n]*\n){0,12}/', $css, $m)) {
        echo "\n### $k ###\n" . implode("\n", array_slice($m[0], 0, 8));
    }
}