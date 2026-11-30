<?php
function sh($c){return trim((string)shell_exec($c));}
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo sh('grep -Rnl --include="*.css" "agency-resource-tag" '.$root.'/assets 2>/dev/null')."\n";
foreach (glob($root.'/assets/*.css') ?: [] as $f) {
  $c=file_get_contents($f);
  if (strpos($c,'agency-resource-tag')===false) continue;
  echo "FILE=".basename($f)."\n";
  if (preg_match_all('/\.agency-resource-tag[^{]*\{[^}]*\}/',$c,$m)) {
    foreach ($m[0] as $r) echo $r."\n";
  }
  if (preg_match_all('/\.tab-header__tags[^{]*\{[^}]*\}/',$c,$m)) {
    foreach (array_slice($m[0],0,5) as $r) echo $r."\n";
  }
}
echo "current compare link css:\n";
$pc=file_get_contents($root.'/assets/product-compare.css');
if (preg_match('/\.product-compare-specs-link[^{]*\{[^}]*\}/s',$pc,$m)) echo $m[0]."\n";
foreach (preg_match_all('/\.product-compare-specs-link[^\{]+\{[^}]+\}/',$pc,$m) ? $m[0] : [] as $r) echo $r."\n\n";
echo "DONE\n";
