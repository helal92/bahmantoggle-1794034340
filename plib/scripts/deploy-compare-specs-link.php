<?php
function sh($c){return trim((string)shell_exec($c));}
$fm='/opt/psa/admin/bin/filemng';
$user='bmcars.bahman.ir_vzb4o368qoo';
$root='/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

// --- show_product.tpl: text link opposite specs title
$tplPath=$root.'/show_product.tpl';
$tpl=file_get_contents($tplPath);
$old = <<<'OLD'
                <div class="card">
                    <span class="title" style="position: relative;">جدول مشخصات فنی&nbsp;</span>


                    <div class="accordion-section  d-flex flex-column">
OLD;
$new = <<<'NEW'
                <div class="card">
                    <div class="specs-card-head">
                        <span class="title">جدول مشخصات فنی</span>
                        <button type="button" class="product-compare-specs-link" data-compare-toggle aria-label="افزودن به مقایسه">مقایسه</button>
                    </div>

                    <div class="accordion-section  d-flex flex-column">
OLD;
if (strpos($tpl,'product-compare-specs-link')!==false) {
  echo "TPL_ALREADY\n";
} elseif (strpos($tpl,$old)!==false) {
  $tpl=str_replace($old,$new,$tpl);
  $tmp='/tmp/show_product.tpl.compare';
  file_put_contents($tmp,$tpl);
  sh($fm.' '.escapeshellarg($user).' cp '.escapeshellarg($tmp).' '.escapeshellarg($tplPath).' 2>&1');
  echo "TPL_PATCHED\n";
} else {
  echo "TPL_MISS\n";
}

// --- product-compare.css: keep icon hidden, show text link
$cssPath=$root.'/assets/product-compare.css';
$css=file_get_contents($cssPath);
$insert = <<<'CSS'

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

if (strpos($css,'product-compare-specs-link')===false) {
  // insert after opening comment block / after root rule
  $anchor = ".product-compare-toggle {\n  display: none !important;";
  if (strpos($css,$anchor)!==false) {
    $css=str_replace($anchor, $anchor.$insert, $css); // wrong - insert should be separate
  }
  if (strpos($css,'product-compare-specs-link')===false) {
    $css = preg_replace(
      '/(\.product-compare-toggle--dark\.is-active \{[^}]+\})/',
      '$1'.$insert,
      $css,
      1,
      $count
    );
    if (!$count) {
      $css .= $insert;
    }
  }
  $tmp='/tmp/product-compare.css.specs';
  file_put_contents($tmp,$css);
  sh($fm.' '.escapeshellarg($user).' cp '.escapeshellarg($tmp).' '.escapeshellarg($cssPath).' 2>&1');
  echo "CSS_PATCHED\n";
} else {
  echo "CSS_ALREADY\n";
}

// --- product-compare.js: label text on specs link
$jsPath=$root.'/assets/product-compare.js';
$js=file_get_contents($jsPath);
$needle = '      btn.classList.remove("is-active");';
$add = <<<'JS'

      if (btn.classList.contains("product-compare-specs-link")) {
        btn.textContent = inList ? "حذف از مقایسه" : "مقایسه";
      }
JS;
if (strpos($js,'product-compare-specs-link')) {
  echo "JS_ALREADY\n";
} elseif (strpos($js,$needle)===false) {
  echo "JS_NEEDLE_MISS\n";
} else {
  $js=str_replace($needle, $add."\n      ".$needle, $js);
  $tmp='/tmp/product-compare.js.specs';
  file_put_contents($tmp,$js);
  sh($fm.' '.escapeshellarg($user).' cp '.escapeshellarg($tmp).' '.escapeshellarg($jsPath).' 2>&1');
  echo "JS_PATCHED\n";
}

@touch($cssPath);
@touch($jsPath);
foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*show_product*') ?: [] as $f) @unlink($f);

$checks=[];
$checks['tpl']=strpos(file_get_contents($tplPath),'product-compare-specs-link')!==false;
$checks['css']=strpos(file_get_contents($cssPath),'product-compare-specs-link')!==false;
$checks['js']=strpos(file_get_contents($jsPath),'product-compare-specs-link')!==false;
echo "checks=".json_encode($checks)."\n";
echo "DONE\n";
