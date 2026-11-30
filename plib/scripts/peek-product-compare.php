<?php
function sh($c){return trim((string)shell_exec($c));}
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo "grep=\n".sh('grep -Rnl --include="*.tpl" --include="*.js" --include="*.css" -e "compare\|مقایسه\|table-specs\|product_compare" '.$root.' 2>/dev/null')."\n";
foreach (['show_product.tpl','assets/product-gallery.js','assets/product.js','assets/product-compare.js','assets/company-page.js'] as $f) {
  $p=$root.'/'.$f;
  if (!is_file($p)) continue;
  echo "=== $f ===\n";
  $c=file_get_contents($p);
  foreach (explode("\n",$c) as $i=>$l) {
    if (stripos($l,'compare')!==false || stripos($l,'مقایسه')!==false || stripos($l,'table-specs')!==false) echo ($i+1).":".$l."\n";
  }
}
echo "config:\n".sh('grep -n -E "compare|product_compare" /var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php | head -30')."\n";
echo "DONE\n";
