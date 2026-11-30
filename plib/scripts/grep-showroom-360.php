<?php
$cfg=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php');
foreach(['showroom','360_link','showrooms_json'] as $k){
  echo "=== $k ===\n";
  $n=0;$pos=0;
  while(($p=strpos($cfg,$k,$pos))!==false && $n<5){
    echo substr($cfg,max(0,$p-80),220)."\n---\n";
    $pos=$p+strlen($k);$n++;
  }
}
