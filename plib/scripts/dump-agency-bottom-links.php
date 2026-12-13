<?php
$tpl=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/agency.tpl');
if(preg_match('/bottom-links[\s\S]{0,2800}/',$tpl,$m)) echo $m[0];
