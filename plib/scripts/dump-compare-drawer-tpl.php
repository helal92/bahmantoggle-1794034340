<?php
$tpl=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/show_product.tpl');
if(preg_match('/<div[^>]+data-compare-drawer[\s\S]{0,3500}/',$tpl,$m)) echo $m[0];
if(preg_match('/product-compare-root[\s\S]{0,800}/',$tpl,$m)) echo "\n---ROOT---\n".$m[0];
if(preg_match('/compare_peers[\s\S]{0,400}/',$tpl,$m)) echo "\n---PEERS PHP---\n".$m[0];
