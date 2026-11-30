<?php
$js=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product-compare.js');
$parts=[
  'renderBar'=>1500,
  'addCurrent'=>1200,
  'openDrawer'=>1200,
  'buildMatrix'=>400,
  'renderPeers'=>900,
];
foreach ($parts as $fn=>$len) {
  $i=strpos($js,'function '.$fn);
  echo "=== $fn @ $i ===\n";
  echo substr($js,$i,min($len,strlen($js)-$i))."\n\n";
}
// drawer tpl in show_product
$tpl=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/show_product.tpl');
$p=strpos($tpl,'product-compare-drawer');
echo "=== tpl drawer ===\n".substr($tpl,$p,800)."\n";
