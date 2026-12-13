<?php
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo shell_exec('grep -Rnl --include="*.tpl" --include="*.css" --include="*.js" -e "agency-route-actions\|accordion-item--cancelled\|bottom-links--inline" '.$root.' 2>/dev/null');
