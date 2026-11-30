<?php
$tpl=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/show_product.tpl');
if(preg_match('/<section id="section-gallery"[\s\S]*?<\/section>/',$tpl,$m)) echo $m[0];
