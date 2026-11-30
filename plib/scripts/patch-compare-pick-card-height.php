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

$marker = '/* compare pick-card height */';
if (strpos($css, $marker) !== false) {
    echo "ALREADY\n";
    exit(0);
}

$patch = <<<'CSS'

/* compare pick-card height */
.product-compare-pick-card {
  min-height: 188px;
  padding: 16px 12px 22px;
  gap: 10px;
  justify-content: flex-start;
  box-sizing: border-box;
}

.product-compare-pick-card__img,
.product-compare-pick-card__ph {
  height: 68px;
  flex-shrink: 0;
}

.product-compare-pick-card__title {
  display: block;
  min-height: 2.6em;
  padding: 0 4px;
  line-height: 1.5;
}

.product-compare-pick-card__action {
  margin-top: auto;
  padding-top: 8px;
}
CSS;

$css .= $patch;
$tmp = '/tmp/product-compare.css.pick-card-h';
file_put_contents($tmp, $css);
sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cssPath));

echo (strpos(file_get_contents($cssPath), $marker) !== false ? "OK\n" : "VERIFY_FAIL\n");