<?php
$js=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product-compare.js');
$i=strpos($js,'function buildMatrix');
$j=strpos($js,'function renderPeers');
echo substr($js,$i,$j-$i);
