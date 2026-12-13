<?php
$css=file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css');
preg_match_all('/[^\n]*agency-route[^\n]*\n(?:[^\n]*\n){0,15}/',$css,$m);
echo implode("\n",$m[0]);
