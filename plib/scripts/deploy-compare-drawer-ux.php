<?php
declare(strict_types=1);

$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';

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
    echo json_encode(['ok' => false, 'error' => 'missing plib/assets/product-compare.js', 'tried' => $jsSrc], JSON_UNESCAPED_UNICODE);
    exit(1);
}

$jsPath = $root . '/assets/product-compare.js';
$cssPath = $root . '/assets/product-compare.css';
$tplPath = $root . '/show_product.tpl';
$cfgPath = $root . '/config.php';

$tmpJs = '/tmp/product-compare.js.drawer-ux';
file_put_contents($tmpJs, file_get_contents($jsSrc));
sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpJs) . ' ' . escapeshellarg($jsPath));

$css = file_get_contents($cssPath);
$uxCss = <<<'CSS'

/* Compare drawer UX: no bottom bar; search peers; add columns */
.product-compare-bar {
  display: none !important;
}

body.has-product-compare-bar {
  padding-bottom: 0 !important;
}

.product-compare-peer-search-wrap {
  display: block;
  margin: 12px 0 16px;
}

.product-compare-peer-search {
  width: 100%;
  max-width: 420px;
  padding: 10px 14px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font: inherit;
  background: #fff;
}

.product-compare-drawer__peers h3 {
  margin: 0 0 4px;
  font-size: 1.05rem;
}

.product-compare-drawer__peers-empty {
  margin: 8px 0 0;
  color: #666;
  font-size: 0.95rem;
}

.product-compare-drawer__peers-list {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.product-compare-table__add-col {
  vertical-align: middle;
  min-width: 120px;
}

.product-compare-table__add-slot {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  min-height: 96px;
  width: 100%;
  padding: 12px 8px;
  border: 1px dashed #aaa;
  border-radius: 8px;
  background: #fafafa;
  color: #222;
  cursor: pointer;
  font: inherit;
}

.product-compare-table__add-slot:hover,
.product-compare-table__add-slot:focus-visible {
  border-color: #111;
  background: #f0f0f0;
}

.product-compare-table__add-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  height: 36px;
  border: 1px solid #111;
  border-radius: 50%;
  font-size: 1.4rem;
  line-height: 1;
}

.product-compare-table__empty-cell {
  color: #bbb;
}

.product-compare-table__remove {
  display: block;
  margin: 6px auto 0;
  padding: 0 6px;
  border: none;
  background: transparent;
  color: #888;
  cursor: pointer;
  font-size: 1.25rem;
  line-height: 1;
}

.product-compare-table__remove:hover {
  color: #c00;
}
CSS;

if (strpos($css, 'Compare drawer UX: no bottom bar') === false) {
    $css .= $uxCss;
    $tmpCss = '/tmp/product-compare.css.drawer-ux';
    file_put_contents($tmpCss, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath));
}

$tpl = file_get_contents($tplPath);
$oldPeers = '<section class="product-compare-drawer__peers" data-compare-peers hidden>
                    <h3>پیشنهاد برای مقایسه</h3>
                    <div class="product-compare-drawer__peers-list" data-compare-peers-list></div>
                </section>';
$newPeers = '<section class="product-compare-drawer__peers" data-compare-peers hidden>
                    <h3>افزودن محصول به مقایسه</h3>
                    <label class="product-compare-peer-search-wrap">
                        <span class="visually-hidden">جستجو در محصولات هم‌دسته</span>
                        <input type="search" class="product-compare-peer-search" data-compare-peer-search placeholder="جستجو در محصولات هم‌دسته…" autocomplete="off" enterkeyhint="search">
                    </label>
                    <div class="product-compare-drawer__peers-list" data-compare-peers-list></div>
                </section>';

if (strpos($tpl, 'data-compare-peer-search') === false) {
    if (strpos($tpl, $oldPeers) !== false) {
        $tpl = str_replace($oldPeers, $newPeers, $tpl);
    } elseif (preg_match('/<section class="product-compare-drawer__peers"[^>]*>/', $tpl)) {
        $tpl = preg_replace(
            '/<section class="product-compare-drawer__peers"[\s\S]*?<\/section>/',
            $newPeers,
            $tpl,
            1
        );
    }
    $tmpTpl = '/tmp/show_product.tpl.drawer-ux';
    file_put_contents($tmpTpl, $tpl);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpTpl) . ' ' . escapeshellarg($tplPath));
}

$cfg = file_get_contents($cfgPath);
$cfgChanged = false;
if (strpos($cfg, 'bahman_cms_product_compare_peers(int $productId, string $categoryId, array $companyIds, int $limit = 6)') !== false) {
    $cfg = str_replace(
        'bahman_cms_product_compare_peers(int $productId, string $categoryId, array $companyIds, int $limit = 6)',
        'bahman_cms_product_compare_peers(int $productId, string $categoryId, array $companyIds, int $limit = 80)',
        $cfg
    );
    $cfgChanged = true;
}
$peerCallNeedle = "\$compareCompanyIds,\n                    6\n                );";
$peerCallNew = "\$compareCompanyIds,\n                    80\n                );";
if (strpos($cfg, $peerCallNeedle) !== false) {
    $cfg = str_replace($peerCallNeedle, $peerCallNew, $cfg);
    $cfgChanged = true;
}
if ($cfgChanged) {
    $tmpCfg = '/tmp/config.php.compare-peers';
    file_put_contents($tmpCfg, $cfg);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCfg) . ' ' . escapeshellarg($cfgPath));
}

$verify = [
    'js_open' => strpos(file_get_contents($jsPath), 'state.products.length < 1') !== false,
    'js_bar_hidden' => strpos(file_get_contents($jsPath), 'bar.hidden = true') !== false,
    'css_no_bar' => strpos(file_get_contents($cssPath), 'Compare drawer UX: no bottom bar') !== false,
    'tpl_search' => strpos(file_get_contents($tplPath), 'data-compare-peer-search') !== false,
    'cfg_80' => strpos(file_get_contents($cfgPath), "                    80\n") !== false
        || strpos(file_get_contents($cfgPath), 'int $limit = 80') !== false,
];

echo json_encode(['ok' => !in_array(false, $verify, true), 'verify' => $verify], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);