<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo "===TPL===\n";
$tpl=file_get_contents($root.'/show_product.tpl');
$n=strpos($tpl,'product-compare');
if($n!==false) echo substr($tpl,$n-200,4500);
echo "\n===CSS peers/bar===\n";
$css=file_get_contents($root.'/assets/product-compare.css');
foreach(['product-compare-bar','product-compare-drawer__peers','product-compare-peer'] as $k){
  if(preg_match('/[^}]*'.$k.'[^}]*\{[^}]*\}/s',$css,$m)) echo $m[0]."\n---\n";
}
