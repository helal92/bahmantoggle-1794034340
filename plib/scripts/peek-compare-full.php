<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
foreach (['assets/product-compare.js','assets/product-compare.css','show_product.tpl'] as $f) {
  echo "=== $f size=".filesize($root.'/'.$f)." ===\n";
}
echo shell_exec('grep -n "renderBar\|openDrawer\|addCurrent\|product-compare-bar\|data-compare-open\|peers" '.$root.'/assets/product-compare.js | head -40');
echo "\n---config compare---\n";
echo shell_exec('grep -n "product_compare" '.$root.'/config.php | head -25');
