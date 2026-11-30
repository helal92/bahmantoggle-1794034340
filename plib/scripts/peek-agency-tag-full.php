<?php
$c=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css');
$p=strpos($c,'agency-resource-tag');
echo substr($c,max(0,$p-200),2000)."\n";
