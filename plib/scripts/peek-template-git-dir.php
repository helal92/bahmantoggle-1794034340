<?php
echo "=== /var/www/vhosts/bahman.ir/git ===\n";
echo shell_exec('ls -la /var/www/vhosts/bahman.ir/git 2>&1 | head -40');
echo "=== deeper git dirs ===\n";
echo shell_exec('find /var/www/vhosts/bahman.ir /var/www/vhosts/sitepanel.bahman.ir -name .git -o -name "*.git" 2>/dev/null | head -40');
echo "=== config markers ===\n";
$cfg = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php');
echo 'any_status=' . (strpos($cfg, 'bahman_cms_load_contents_any_status') !== false ? '1' : '0') . "\n";
echo 'out_link=' . (strpos($cfg, 'out_link') !== false ? '1' : '0') . "\n";
echo 'len=' . strlen($cfg) . "\n";
