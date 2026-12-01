<?php
$candidates = [
    '/var/www/vhosts/bahman.ir/sitefile.bahman.ir/httpdocs/scripts/file.php',
    '/var/www/vhosts/bahman.ir/subdomains/sitefile/httpdocs/scripts/file.php',
    '/var/www/vhosts/bahman.ir/httpdocs/scripts/file.php',
    '/var/www/vhosts/bahman.ir/sitefile/scripts/file.php',
    '/var/www/vhosts/bahman.ir/sitefile/httpdocs/scripts/file.php',
    '/var/www/vhosts/sitefile.bahman.ir/httpdocs/scripts/file.php',
];
foreach ($candidates as $p) {
    echo $p . ' ' . (is_file($p) ? 'YES' : 'no') . "\n";
}
echo "--- plesk ---\n";
echo shell_exec('/usr/sbin/plesk bin subdomain --list bahman.ir 2>&1');
echo "\n--- dom ---\n";
echo shell_exec('/usr/sbin/plesk bin site --list 2>&1 | head -40');