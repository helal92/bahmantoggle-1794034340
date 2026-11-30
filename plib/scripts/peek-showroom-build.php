<?php
$lines=file('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php');
foreach($lines as $i=>$line){
  if(stripos($line,'showroom')!==false && stripos($line,'//')===false) echo ($i+1).":".$line;
}
