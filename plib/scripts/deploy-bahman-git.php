<?php
echo "=== before ===\n";
echo shell_exec('plesk ext git --get-last-commit -domain bahman.ir -name bahman.git 2>&1');
echo "=== fetch ===\n";
echo shell_exec('plesk ext git --fetch -domain bahman.ir -name bahman.git 2>&1');
echo "=== deploy ===\n";
echo shell_exec('plesk ext git --deploy -domain bahman.ir -name bahman.git 2>&1');
echo "=== after ===\n";
echo shell_exec('plesk ext git --get-last-commit -domain bahman.ir -name bahman.git 2>&1');
echo shell_exec('git --git-dir=/var/www/vhosts/bahman.ir/git/bahman.git rev-parse HEAD 2>&1');
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
foreach ([
    'config.php',
    'show_product.tpl',
    'index.tpl',
    'assets/showroom.js',
    'assets/showroom.css',
    'assets/agency-cards.css',
    'assets/product-compare.js',
    'assets/product-compare.css',
    'assets/footer-bahman.js',
    'assets/product-menu-lazy.js',
] as $f) {
    $path = $root . '/' . $f;
    echo $f . ' ' . (is_file($path) ? hash_file('sha256', $path) . ' ' . filesize($path) : 'MISSING') . "\n";
}
