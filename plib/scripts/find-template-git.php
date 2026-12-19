<?php
$candidates = [
    '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman',
    '/var/www/vhosts/bahman.ir/httpdocs/templates',
    '/var/www/vhosts/bahman.ir/httpdocs',
    '/var/www/vhosts/bahman.ir',
    '/var/www/vhosts/bahman.ir/git',
    '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman.git',
];
foreach ($candidates as $path) {
    $git = is_dir($path . '/.git') || is_file($path . '/.git');
    echo $path . ' exists=' . (file_exists($path) ? '1' : '0') . ' git=' . ($git ? '1' : '0') . "\n";
    if ($git) {
        echo shell_exec('git -C ' . escapeshellarg($path) . ' rev-parse --show-toplevel 2>&1');
        echo shell_exec('git -C ' . escapeshellarg($path) . ' remote -v 2>&1');
        echo shell_exec('git -C ' . escapeshellarg($path) . ' status -sb 2>&1');
    }
}
echo "=== find .git under vhost (depth 4) ===\n";
echo shell_exec('find /var/www/vhosts/bahman.ir -maxdepth 4 -name .git -print 2>/dev/null');
echo "=== plesk git repos? ===\n";
echo shell_exec('plesk bin site -l 2>/dev/null | head');
echo shell_exec('ls -la /var/www/vhosts/bahman.ir/httpdocs/templates/bahman | head -20');
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
foreach (['config.php','assets/showroom.js','assets/showroom.css','assets/agency-cards.css','show_product.tpl'] as $f) {
    $path = $root . '/' . $f;
    echo $f . ' ' . (is_file($path) ? hash_file('sha256', $path) . ' ' . filesize($path) : 'MISSING') . "\n";
}
