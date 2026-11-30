<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo shell_exec('grep -Rnl --include="*.tpl" --include="*.js" --include="*.css" -e "showroom" '.$root.' 2>/dev/null | head -40');
