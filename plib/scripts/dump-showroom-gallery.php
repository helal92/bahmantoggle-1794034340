<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo "===SHOWROOM TPL===\n";
echo file_get_contents($root.'/showroom.tpl');
echo "\n===SHOWROOM JS (gallery parts)===\n";
$js=file_get_contents($root.'/assets/showroom.js');
foreach(['gallery','Gallery','GALLERY'] as $k){
  $n=0;$pos=0;
  while(($p=strpos($js,$k,$pos))!==false && $n<3){
    echo substr($js,max(0,$p-120),500)."\n---\n";
    $pos=$p+strlen($k);$n++;
  }
}
echo "\n===PRODUCT GALLERY TPL===\n";
$tpl=file_get_contents($root.'/show_product.tpl');
if(preg_match('/section class="color-gallery"[\s\S]{0,4500}/',$tpl,$m)) echo $m[0];
