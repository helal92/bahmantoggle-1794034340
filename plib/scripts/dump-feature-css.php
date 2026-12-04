<?php
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo shell_exec('grep -Rnl --include="*.css" feature_highlights ' . escapeshellarg($root) . ' 2>/dev/null');