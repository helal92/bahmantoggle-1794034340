<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$cfgPath = $root . '/config.php';
$cfg = file_get_contents($cfgPath);
$needle = "                    'gallery' => \$hasGallery ? \$galleryPayload : null,\n                ];";
$replacement = "                    'gallery' => \$hasGallery ? \$galleryPayload : null,\n                    'link360' => (trim((string) (\$values['360_link'] ?? '')) !== '') ? trim((string) (\$values['360_link'] ?? '')) : null,\n                ];";
if (strpos($cfg, "'link360'") === false && strpos($cfg, $needle) !== false) {
    $cfg = str_replace($needle, $replacement, $cfg);
    $tmp = '/tmp/config.php.showroom-360';
    file_put_contents($tmp, $cfg);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cfgPath));
}

$jsSrc = dirname(__DIR__) . '/assets/showroom.js';
foreach (glob('/usr/local/psa/var/modules/*/plib/assets/showroom.js') ?: [] as $c) {
    if (is_readable($c)) {
        $jsSrc = $c;
        break;
    }
}
if (is_readable($jsSrc)) {
    $tmpJs = '/tmp/showroom.js.360';
    file_put_contents($tmpJs, file_get_contents($jsSrc));
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpJs) . ' ' . escapeshellarg($root . '/assets/showroom.js'));
}

$cfg = file_get_contents($cfgPath);
$js = file_get_contents($root . '/assets/showroom.js');
$verify = [
    'cfg' => strpos($cfg, "'link360'") !== false,
    'js' => strpos($js, 'syncGallery360Tab') !== false && strpos($js, 'data-showroom-360-link') !== false,
];
echo json_encode(['ok' => !in_array(false, $verify, true), 'verify' => $verify], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);