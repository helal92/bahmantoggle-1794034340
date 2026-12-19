<?php
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
echo "root_exists=" . (is_dir($root) ? '1' : '0') . "\n";
echo "git_dir=" . (is_dir($root . '/.git') ? '1' : '0') . "\n";
if (!is_dir($root . '/.git')) {
    echo "NOT_A_GIT_REPO\n";
    exit(0);
}
$cmds = [
    'pwd' => 'git -C ' . escapeshellarg($root) . ' rev-parse --show-toplevel',
    'head' => 'git -C ' . escapeshellarg($root) . ' rev-parse HEAD',
    'branch' => 'git -C ' . escapeshellarg($root) . ' status -sb',
    'remote' => 'git -C ' . escapeshellarg($root) . ' remote -v',
    'status' => 'git -C ' . escapeshellarg($root) . ' status --short',
    'log' => 'git -C ' . escapeshellarg($root) . ' log -3 --oneline',
];
foreach ($cmds as $label => $cmd) {
    echo "=== $label ===\n";
    echo shell_exec($cmd . ' 2>&1');
}
$files = [
    'config.php',
    'show_product.tpl',
    'index.tpl',
    'showroom.tpl',
    'assets/showroom.js',
    'assets/showroom.css',
    'assets/agency-cards.css',
    'assets/product-compare.js',
    'assets/product-compare.css',
    'assets/footer-bahman.js',
];
echo "=== hashes ===\n";
foreach ($files as $f) {
    $path = $root . '/' . $f;
    if (!is_file($path)) {
        echo "$f MISSING\n";
        continue;
    }
    echo $f . ' ' . hash_file('sha256', $path) . ' ' . filesize($path) . "\n";
}
