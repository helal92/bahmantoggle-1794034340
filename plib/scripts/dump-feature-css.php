<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/index.css');
$pos = strpos($css, '.feature_highlights');
echo "pos=$pos len=" . strlen($css) . "\n";
if ($pos !== false) {
    echo substr($css, $pos, 4500);
}
echo "\n---MEDIA---\n";
if (preg_match_all('/@media[^{]+\{[^{}]*feature_highlights[\s\S]{0,800}/', $css, $m)) {
    echo implode("\n====\n", $m[0]);
}