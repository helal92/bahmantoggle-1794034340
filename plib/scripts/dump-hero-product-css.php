<?php
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo shell_exec('grep -Rnl --include="*.css" -e "hero_product" -e "hero-media" ' . escapeshellarg($root . '/assets') . ' 2>/dev/null');