<?php
$repo = '/var/www/vhosts/bahman.ir/git/bahman.git';
echo "bare=" . (is_dir($repo) ? '1' : '0') . "\n";
echo shell_exec('git --git-dir=' . escapeshellarg($repo) . ' rev-parse HEAD 2>&1');
echo shell_exec('git --git-dir=' . escapeshellarg($repo) . ' branch -av 2>&1');
echo shell_exec('git --git-dir=' . escapeshellarg($repo) . ' log -5 --oneline 2>&1');
echo "=== config ===\n";
echo shell_exec('git --git-dir=' . escapeshellarg($repo) . ' config --list 2>&1');
echo "=== hooks ===\n";
echo shell_exec('ls -la ' . escapeshellarg($repo . '/hooks') . ' 2>&1');
echo "=== cms bare ===\n";
$cms = '/var/www/vhosts/bahman.ir/git/baharcms_smarty_2025.git';
echo shell_exec('git --git-dir=' . escapeshellarg($cms) . ' log -1 --oneline 2>&1');
echo shell_exec('git --git-dir=' . escapeshellarg($cms) . ' config --get remote.origin.url 2>&1');
echo "=== plesk git ===\n";
echo shell_exec('plesk bin extension --list 2>&1 | grep -i git');
echo shell_exec('plesk ext git --help 2>&1 | head -30');
