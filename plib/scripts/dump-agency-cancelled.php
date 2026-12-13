<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
foreach (['agency.tpl','assets/agency-cards.css'] as $f) {
  echo "=== $f ===\n";
  $c=file_get_contents($root.'/'.$f);
  foreach (['agency-route-actions','accordion-item--cancelled','bottom-links--inline','لغو'] as $k) {
    $p=strpos($c,$k);
    if($p!==false) echo substr($c,max(0,$p-400),1200)."\n---\n";
  }
}
