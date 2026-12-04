<?php
$hits = [];
$roots = [
    '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman',
    '/var/www/vhosts/bahman.ir/httpdocs/config',
];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (!$f->isFile()) continue;
    $name = $f->getFilename();
    if (!preg_match('/\.(php|tpl|js)$/', $name)) continue;
    $c = @file_get_contents($f->getPathname());
    if ($c && strpos($c, 'template_version') !== false) {
        $hits[] = $f->getPathname();
    }
}
echo implode("\n", $hits), "\n";
$hdr = file_get_contents('/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/header.tpl');
if (preg_match('/template_version.{0,120}/', $hdr, $m)) echo "HDR ".$m[0]."\n";