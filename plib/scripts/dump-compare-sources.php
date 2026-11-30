<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
file_put_contents('/tmp/compare.js.txt', file_get_contents($root.'/assets/product-compare.js'));
file_put_contents('/tmp/compare.css.txt', file_get_contents($root.'/assets/product-compare.css'));
$cfg=file_get_contents($root.'/config.php');
$p=strpos($cfg,'function bahman_cms_product_compare_peers');
echo substr($cfg,$p,1200)."\n---\n";
$p2=strpos($cfg,"case 'product_compare_json':");
echo substr($cfg,$p2,900)."\n";
echo "WROTE /tmp/compare.js.txt len=".strlen(file_get_contents('/tmp/compare.js.txt'))."\n";
