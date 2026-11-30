<?php
$css=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/showroom.css');
preg_match_all('/\.showroom-gallery[^\{]+\{[^}]+\}/s',$css,$m);
echo implode("\n\n",$m[0]);
