<?php
$js=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product-compare.js');
// print toggle handler section
$p=strpos($js,'data-compare-toggle');
echo substr($js,max(0,$p-500),2500);
