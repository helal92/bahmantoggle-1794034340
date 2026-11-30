<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$cssPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/product-compare.css';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$css = file_get_contents($cssPath);
if ($css === false) {
    echo "READ_FAIL\n";
    exit(1);
}

$marker = '/* compare add-slot vertical center */';
if (strpos($css, $marker) !== false) {
    echo "ALREADY\n";
    exit(0);
}

$css = preg_replace(
    '/\.product-compare-table__add-col\s*\{[^}]+\}/',
    '',
    $css,
    1
);

$css = preg_replace(
    '/\.product-compare-table__add-slot\s*\{[^}]+\}/s',
    '',
    $css,
    1
);

$css = preg_replace(
    '/\.product-compare-table__add-slot:hover,\s*\n\.product-compare-table__add-slot:focus-visible\s*\{[^}]+\}/',
    '',
    $css,
    1
);

$patch = <<<'CSS'

/* compare add-slot vertical center */
.product-compare-table thead th.product-compare-table__add-col {
  position: relative;
  vertical-align: middle;
  min-width: 120px;
  padding: 12px 14px;
}

.product-compare-table__add-slot {
  position: absolute;
  inset: 12px 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  width: auto;
  min-height: 0;
  margin: 0;
  padding: 12px 10px;
  border: 1px dashed #bdbdbd;
  border-radius: 0;
  background: #fafafa;
  color: #333;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 500;
  text-align: center;
  box-sizing: border-box;
}

.product-compare-table__add-slot:hover,
.product-compare-table__add-slot:focus-visible {
  border-color: #111;
  background: #f0f0f0;
}
CSS;

$css .= $patch;
$tmp = '/tmp/product-compare.css.add-center';
file_put_contents($tmp, $css);
sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cssPath));

$out = file_get_contents($cssPath);
echo (strpos($out, $marker) !== false ? "OK\n" : "VERIFY_FAIL\n");