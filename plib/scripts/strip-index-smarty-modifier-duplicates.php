<?php
declare(strict_types=1);

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd));
}

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$idx = '/var/www/vhosts/bahman.ir/httpdocs/index.php';
$php = is_file('/opt/plesk/php/8.3/bin/php') ? '/opt/plesk/php/8.3/bin/php' : 'php';

$c = (string) file_get_contents($idx);
$before = $c;

foreach (['persian_digits', 'meta_excerpt'] as $mod) {
    $pattern = '/\n\$smarty->registerPlugin\(\s*\n\s*\'modifier\',\s*\n\s*\''
        . preg_quote($mod, '/')
        . '\',[\s\S]*?\n\);\s*/';
    $c = preg_replace($pattern, "\n", $c, 1, $count);
    echo "removed_{$mod}={$count}\n";
}

if ($c === $before) {
    echo "NO_CHANGE\n";
    exit(0);
}

$tmp = '/tmp/index.php.strip-smarty-modifiers';
file_put_contents($tmp, $c);
$lint = sh($php . ' -l ' . escapeshellarg($tmp));
echo 'lint=' . $lint . "\n";
if (strpos($lint, 'No syntax errors') === false) {
    exit(1);
}

echo sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($idx) . ' 2>&1') . "\n";

foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*sales*') ?: [] as $file) {
    @unlink($file);
}

$page = sh('curl -s --max-time 30 -H "Host: bahman.ir" "http://127.0.0.1/sales?_=' . time() . '"');
if ($page === '') {
    $page = sh('curl -s --max-time 30 -H "Host: bahman.ir" "http://172.20.14.76/sales?_=' . time() . '"');
}
echo 'page_len=' . strlen($page) . "\n";
echo 'fatal=' . (stripos($page, 'Fatal error') !== false ? '1' : '0') . "\n";
if (preg_match_all('/sales-inactive-company__count"[^>]*>([^<]+)</u', $page, $m)) {
    echo 'counts=' . json_encode(array_slice($m[1], 0, 5), JSON_UNESCAPED_UNICODE) . "\n";
}
echo 'desc_count=' . substr_count($page, 'sales-inactive-item__desc') . "\n";
echo "DONE\n";