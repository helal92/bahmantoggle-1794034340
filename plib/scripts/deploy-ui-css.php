<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$destDir = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/';
$srcDir = __DIR__ . '/../resources/ui-css/';
$files = [
    'circular.css' => 'sales page: phone and tablet layout',
    'about_contact_bahman.css' => 'Banner is its own hero',
    'hero-media-fix.css' => 'product hero: video at its own height',
    'hero-video-control.css' => 'padding-inline-start: 72px',
];

foreach ($files as $name => $marker) {
    $data = file_get_contents($srcDir . $name);
    if (!is_string($data) || strpos($data, $marker) === false) {
        echo "SRC_FAIL $name\n";
        exit(1);
    }
    $tmp = '/tmp/ui-' . $name;
    file_put_contents($tmp, $data);
    $cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($destDir . $name) . ' 2>&1'));
    $out = file_get_contents($destDir . $name);
    $ok = is_string($out) && strpos($out, $marker) !== false && strlen($out) === strlen($data);
    echo $name . ' cp=' . $cp . ' ok=' . ($ok ? '1' : '0') . ' bytes=' . (is_string($out) ? strlen($out) : 0) . "\n";
    @unlink($tmp);
    if (!$ok) {
        exit(1);
    }
}
echo "DONE\n";
