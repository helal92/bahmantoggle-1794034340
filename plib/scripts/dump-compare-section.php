<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo "show_product table-specs block:\n";
$lines=file($root.'/show_product.tpl');
for ($i=75;$i<120;$i++) if(isset($lines[$i])) echo ($i+1).":".$lines[$i];
echo "---\n";
for ($i=250;$i<285;$i++) if(isset($lines[$i])) echo ($i+1).":".$lines[$i];
echo "---css hidden---\n";
$c=file_get_contents($root.'/assets/product-compare.css');
foreach(explode("\n",$c) as $i=>$l) {
  if (stripos($l,'display:none')!==false || stripos($l,'hidden')!==false || stripos($l,'product-compare-toggle')!==false) echo ($i+1).":".$l."\n";
}
echo "---footer includes---\n";
echo shell_exec('grep -n product-compare '.$root.'/includes/footer_include.tpl '.$root.'/show_product.tpl 2>/dev/null');
echo "DONE\n";
