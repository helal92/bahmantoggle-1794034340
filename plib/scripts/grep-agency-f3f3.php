<?php
$css = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css');
$p = strpos($css, '#f3f3f3');
echo substr($css, max(0, $p - 250), 600);