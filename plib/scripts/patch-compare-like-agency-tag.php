<?php
function sh($c) { return trim((string) shell_exec($c)); }
$fm = '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

$tplPath = $root . '/show_product.tpl';
$tpl = file_get_contents($tplPath);
$oldBtn = '<button type="button" class="product-compare-specs-link" data-compare-toggle aria-label="افزودن به مقایسه">مقایسه</button>';
$newBtn = '<button type="button" class="product-compare-specs-link agency-resource-tag" data-compare-toggle aria-label="افزودن به مقایسه">مقایسه</button>';
if (strpos($tpl, 'product-compare-specs-link agency-resource-tag') !== false) {
    echo "TPL_ALREADY\n";
} elseif (strpos($tpl, $oldBtn) !== false) {
    $tpl = str_replace($oldBtn, $newBtn, $tpl);
    file_put_contents('/tmp/show_product.tpl.tag', $tpl);
    sh($fm . ' ' . escapeshellarg($user) . ' cp /tmp/show_product.tpl.tag ' . escapeshellarg($tplPath) . ' 2>&1');
    echo "TPL_PATCHED\n";
} else {
    echo "TPL_MISS\n";
}

$cssPath = $root . '/assets/product-compare.css';
$css = file_get_contents($cssPath);

$newBlock = <<<'CSS'

/* Match agency page resource tags (عاملیت‌های لغو شده) */
#table-specs .specs-card-head .product-compare-specs-link {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  text-decoration: none;
  white-space: nowrap;
  cursor: pointer;
  position: relative;
  font-family: inherit;
  font-size: 15px !important;
  font-weight: 600 !important;
  line-height: 1.4;
  padding: 8px 16px 10px !important;
  margin: 0 !important;
  color: #000 !important;
  opacity: 0.8;
  background-color: transparent !important;
  background-image: linear-gradient(#d1d1d1, #d1d1d1) !important;
  background-size: 100% 2px !important;
  background-position: left bottom !important;
  background-repeat: no-repeat !important;
  border: 0 !important;
  border-radius: 0;
  box-shadow: none !important;
  transition: opacity 0.3s ease;
}

#table-specs .specs-card-head .product-compare-specs-link::after {
  content: "";
  position: absolute;
  right: 0;
  left: 0;
  bottom: 0;
  height: 2px;
  background: #000;
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
  z-index: 1;
}

#table-specs .specs-card-head .product-compare-specs-link:hover,
#table-specs .specs-card-head .product-compare-specs-link:focus-visible,
#table-specs .specs-card-head .product-compare-specs-link.is-active {
  opacity: 1;
  color: #000 !important;
  background-color: transparent !important;
  border-color: transparent !important;
}

#table-specs .specs-card-head .product-compare-specs-link:hover::after,
#table-specs .specs-card-head .product-compare-specs-link:focus-visible::after,
#table-specs .specs-card-head .product-compare-specs-link.is-active::after {
  opacity: 1;
}

#table-specs .specs-card-head .product-compare-specs-link:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

#table-specs .specs-card-head .product-compare-specs-link:disabled::after {
  opacity: 0;
}
CSS;

// Remove older minimal link rules if present
if (preg_match('/\/\* Text trigger on specs table.*?\*\/[\s\S]*?\.hero_product \.product-compare-toggle,[\s\S]*?display: none !important;\s*\}/', $css)) {
    $css = preg_replace('/\/\* Text trigger on specs table.*?\*\/[\s\S]*?\.hero_product \.product-compare-toggle,[\s\S]*?display: none !important;\s*\}/', '', $css, 1);
}

// Keep specs-card-head layout if missing
if (strpos($css, '.specs-card-head {') === false) {
    $css .= "\n.specs-card-head {\n  display: flex;\n  align-items: center;\n  justify-content: space-between;\n  gap: 16px;\n  margin-bottom: 8px;\n}\n\n.specs-card-head .title {\n  position: relative;\n}\n\n.hero_product .product-compare-toggle,\n.product-compare-fallback {\n  display: none !important;\n}\n";
}

if (strpos($css, 'Match agency page resource tags') === false) {
    $css .= $newBlock;
    file_put_contents('/tmp/product-compare.css.tag', $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp /tmp/product-compare.css.tag ' . escapeshellarg($cssPath) . ' 2>&1');
    echo "CSS_PATCHED\n";
} else {
    // refresh block anyway
    $css = preg_replace('/\/\* Match agency page resource tags[\s\S]*?opacity: 0;\s*\}/', trim($newBlock), $css, 1, $count);
    if ($count) {
        file_put_contents('/tmp/product-compare.css.tag', $css);
        sh($fm . ' ' . escapeshellarg($user) . ' cp /tmp/product-compare.css.tag ' . escapeshellarg($cssPath) . ' 2>&1');
        echo "CSS_REPLACED\n";
    } else {
        echo "CSS_ALREADY\n";
    }
}

@touch($cssPath);
foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*show_product*') ?: [] as $f) {
    @unlink($f);
}

echo 'checks=' . json_encode([
    'tpl_class' => strpos(file_get_contents($tplPath), 'agency-resource-tag') !== false,
    'css' => strpos(file_get_contents($cssPath), 'Match agency page resource tags') !== false,
], JSON_UNESCAPED_UNICODE) . "\n";
echo "DONE\n";