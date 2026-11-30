<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$jsSrc = dirname(__DIR__) . '/assets/product-compare.js';
if (!is_readable($jsSrc)) {
    foreach (glob('/usr/local/psa/var/modules/*/plib/assets/product-compare.js') ?: [] as $candidate) {
        if (is_readable($candidate)) {
            $jsSrc = $candidate;
            break;
        }
    }
}
if (!is_readable($jsSrc)) {
    echo json_encode(['ok' => false, 'error' => 'missing js'], JSON_UNESCAPED_UNICODE);
    exit(1);
}

$jsPath = $root . '/assets/product-compare.js';
$cssPath = $root . '/assets/product-compare.css';
$tmpJs = '/tmp/product-compare.js.pick-modal';
file_put_contents($tmpJs, file_get_contents($jsSrc));
sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpJs) . ' ' . escapeshellarg($jsPath));

$css = file_get_contents($cssPath);
$block = <<<'CSS'

/* Pick modal — Digikala-style, Bahman chrome */
.product-compare-drawer__peers {
  display: none !important;
}

.product-compare-table__add-slot {
  flex-direction: row;
  justify-content: center;
  min-height: 72px;
  font-size: 13px;
  font-weight: 500;
  color: #333;
}

.product-compare-table__add-icon {
  display: none !important;
}

.product-compare-pick {
  position: absolute;
  inset: 0;
  z-index: 30;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.product-compare-pick[hidden] {
  display: none !important;
}

.product-compare-pick__backdrop {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
}

.product-compare-pick__dialog {
  position: relative;
  display: flex;
  flex-direction: column;
  width: min(640px, 100%);
  max-height: min(82vh, 680px);
  background: #fff;
  border: 1px solid #e0e0e0;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.16);
}

.product-compare-pick__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 18px;
  border-bottom: 1px solid #ececec;
}

.product-compare-pick__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}

.product-compare-pick__close {
  width: 34px;
  height: 34px;
  border: 1px solid #111;
  background: #fff;
  color: #111;
  font-size: 20px;
  line-height: 1;
  cursor: pointer;
  flex-shrink: 0;
}

.product-compare-pick__search-wrap {
  padding: 14px 18px 8px;
}

.product-compare-pick__search {
  width: 100%;
  padding: 11px 14px;
  border: 1px solid #cfcfcf;
  background: #f9f9f9;
  font: inherit;
  font-size: 14px;
}

.product-compare-pick__search:focus {
  outline: none;
  border-color: #111;
  background: #fff;
}

.product-compare-pick__meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 0 18px 10px;
  font-size: 12px;
  color: #666;
}

.product-compare-pick__meta-title {
  font-weight: 500;
  color: #111;
}

.product-compare-pick__grid {
  flex: 1;
  min-height: 120px;
  overflow: auto;
  padding: 0 18px 18px;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  align-content: start;
}

@media (max-width: 520px) {
  .product-compare-pick__grid {
    grid-template-columns: 1fr;
  }
}

.product-compare-pick-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  min-height: 100%;
  padding: 12px 10px 14px;
  border: 1px solid #e6e6e6;
  background: #fff;
  text-align: center;
  cursor: pointer;
  font: inherit;
  color: #111;
}

.product-compare-pick-card:hover,
.product-compare-pick-card:focus-visible {
  border-color: #111;
}

.product-compare-pick-card__img {
  width: 100%;
  max-width: 140px;
  height: 72px;
  object-fit: contain;
}

.product-compare-pick-card__ph {
  width: 100%;
  max-width: 140px;
  height: 72px;
  background: #f2f2f2;
}

.product-compare-pick-card__title {
  font-size: 13px;
  line-height: 1.45;
  font-weight: 500;
}

.product-compare-pick-card__action {
  margin-top: auto;
  font-size: 12px;
  color: #555;
  text-decoration: underline;
}

.product-compare-pick__empty {
  grid-column: 1 / -1;
  margin: 24px 0;
  text-align: center;
  color: #666;
  font-size: 14px;
}
CSS;

if (strpos($css, 'Pick modal — Digikala-style') === false) {
    if (strpos($css, 'Compare drawer UX: no bottom bar') !== false) {
        $css = preg_replace(
            '/\.product-compare-table__add-icon \{[^}]+\}/',
            '.product-compare-table__add-icon { display: none !important; }',
            $css,
            1
        );
        $css = preg_replace(
            '/\.product-compare-table__add-slot \{[^}]+\}/s',
            '.product-compare-table__add-slot {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 72px;
  width: 100%;
  padding: 12px 8px;
  border: 1px dashed #bdbdbd;
  border-radius: 0;
  background: #fafafa;
  color: #333;
  cursor: pointer;
  font: inherit;
  font-size: 13px;
  font-weight: 500;
}',
            $css,
            1
        );
    }
    $css .= $block;
    $tmpCss = '/tmp/product-compare.css.pick-modal';
    file_put_contents($tmpCss, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath));
} elseif (strpos($css, 'product-compare-pick') === false) {
    $css .= $block;
    $tmpCss = '/tmp/product-compare.css.pick-modal';
    file_put_contents($tmpCss, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath));
}

$js = file_get_contents($jsPath);
$verify = [
    'open_pick' => strpos($js, 'data-compare-open-pick') !== false,
    'pick_modal' => strpos($js, 'product-compare-pick') !== false,
    'no_plus_icon' => strpos($js, 'product-compare-table__add-icon') === false,
    'css_modal' => strpos(file_get_contents($cssPath), 'product-compare-pick__dialog') !== false,
];

echo json_encode(['ok' => !in_array(false, $verify, true), 'verify' => $verify], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);