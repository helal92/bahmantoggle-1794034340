<?php
$tpl = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/show_product.tpl');
if (preg_match_all('/<link[^>]+href="[^"]+\.css[^"]*"/', $tpl, $m)) {
    echo implode("\n", $m[0]) . "\n";
}