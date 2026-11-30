<?php
function sh($c) { return trim((string) shell_exec($c)); }
$fm = '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

$tplPath = $root . '/show_product.tpl';
$tpl = file_get_contents($tplPath);
$old = '<div class="card">' . "\n"
    . '                    <span class="title" style="position: relative;">جدول مشخصات فنی&nbsp;</span>' . "\n\n\n"
    . '                    <div class="accordion-section  d-flex flex-column">';
$new = '<div class="card">' . "\n"
    . '                    <div class="specs-card-head">' . "\n"
    . '                        <span class="title">جدول مشخصات فنی</span>' . "\n"
    . '                        <button type="button" class="product-compare-specs-link" data-compare-toggle aria-label="افزودن به مقایسه">مقایسه</button>' . "\n"
    . '                    </div>' . "\n\n"
    . '                    <div class="accordion-section  d-flex flex-column">';

if (strpos($tpl, 'product-compare-specs-link') !== false) {
    echo "TPL_ALREADY\n";
} elseif (strpos($tpl, $old) !== false) {
    $tpl = str_replace($old, $new, $tpl);
    $tmp = '/tmp/show_product.tpl.compare';
    file_put_contents($tmp, $tpl);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($tplPath) . ' 2>&1');
    echo "TPL_PATCHED\n";
} else {
    echo "TPL_MISS\n";
}

$cssPath = $root . '/assets/product-compare.css';
$css = file_get_contents($cssPath);
$cssBlock = <<<'CSS'

/* Text trigger on specs table (no icon in hero) */
.specs-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 8px;
}

.specs-card-head .title {
  position: relative;
}

.product-compare-specs-link {
  display: inline-flex;
  align-items: center;
  margin: 0;
  padding: 0;
  border: 0;
  background: transparent;
  font-family: inherit;
  font-size: 15px;
  font-weight: 600;
  line-height: 1.4;
  color: #05141f;
  cursor: pointer;
  text-decoration: none;
  transition: color 0.2s ease;
  flex-shrink: 0;
}

.product-compare-specs-link:hover,
.product-compare-specs-link.is-active {
  color: #d52315;
}

.product-compare-specs-link:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.hero_product .product-compare-toggle,
.product-compare-fallback {
  display: none !important;
}
CSS;

if (strpos($css, 'product-compare-specs-link') === false) {
    $css .= $cssBlock;
    $tmp = '/tmp/product-compare.css.specs';
    file_put_contents($tmp, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cssPath) . ' 2>&1');
    echo "CSS_PATCHED\n";
} else {
    echo "CSS_ALREADY\n";
}

$jsPath = $root . '/assets/product-compare.js';
$js = file_get_contents($jsPath);

if (strpos($js, 'product-compare-specs-link') !== false) {
    echo "JS_ALREADY\n";
} elseif (strpos($js, 'function syncSpecsLinkLabel(btn, inList)') !== false) {
    echo "JS_HELPER_ALREADY\n";
} else {
    $helper = <<<'JS'

  function syncSpecsLinkLabel(btn, inList) {
    if (!btn.classList.contains("product-compare-specs-link")) {
      return;
    }
    btn.textContent = inList ? "حذف از مقایسه" : "مقایسه";
  }

JS;
    $anchor = '  function syncToggle(state) {';
    if (strpos($js, $anchor) === false) {
        echo "JS_ANCHOR_MISS\n";
    } else {
        $js = str_replace($anchor, $helper . $anchor, $js);
        $js = str_replace(
            '        btn.classList.add("is-active");' . "\n" . '        return;',
            '        btn.classList.add("is-active");' . "\n" . '        syncSpecsLinkLabel(btn, true);' . "\n" . '        return;',
            $js
        );
        $js = str_replace(
            '      btn.setAttribute("aria-label", "افزودن به مقایسه");' . "\n" . '      btn.classList.remove("is-active");',
            '      btn.setAttribute("aria-label", "افزودن به مقایسه");' . "\n" . '      syncSpecsLinkLabel(btn, false);' . "\n" . '      btn.classList.remove("is-active");',
            $js
        );
        $tmp = '/tmp/product-compare.js.specs';
        file_put_contents($tmp, $js);
        sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($jsPath) . ' 2>&1');
        echo "JS_PATCHED\n";
    }
}

@touch($cssPath);
@touch($jsPath);
foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*show_product*') ?: [] as $f) {
    @unlink($f);
}

echo 'checks=' . json_encode([
    'tpl' => strpos(file_get_contents($tplPath), 'product-compare-specs-link') !== false,
    'css' => strpos(file_get_contents($cssPath), 'product-compare-specs-link') !== false,
    'js' => strpos(file_get_contents($jsPath), 'product-compare-specs-link') !== false,
]) . "\n";
echo "DONE\n";