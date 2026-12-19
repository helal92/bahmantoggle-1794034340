<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$cfgPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/config.php';
$jsPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/showroom.js';
$res = __DIR__ . '/../resources';

function fail(string $msg): void
{
    echo $msg . "\n";
    exit(1);
}

function copyAsUser(string $fm, string $user, string $tmp, string $dest): string
{
    return trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($dest) . ' 2>&1'));
}

$cfg = (string) file_get_contents($cfgPath);
if ($cfg === '') {
    fail('CFG_EMPTY');
}

if (strpos($cfg, 'function bahman_cms_load_contents_any_status') === false) {
    $helpers = (string) file_get_contents($res . '/showroom-any-status-helpers.php');
    if ($helpers === '' || strpos($helpers, 'function bahman_cms_load_contents_any_status') === false) {
        fail('HELPERS_MISSING');
    }
    $anchor = "/**\n * Convert Persian / Arabic-Indic digits to ASCII 0-9.\n */";
    if (strpos($cfg, $anchor) === false) {
        fail('HELPER_ANCHOR_MISS');
    }
    $cfg = str_replace($anchor, rtrim($helpers) . "\n\n" . $anchor, $cfg);
}

$oldLoad = <<<'PHP'
            // Products with company for tab grouping
            $productCms = new CmsContent();
            $productCms
                ->setType('product')
                ->setFields('title,image,company')
                ->setCount(-1);
            $allProducts = $productCms->execute();
            unset($productCms);
            if (!is_array($allProducts)) {
                $allProducts = [];
            }
            $allProducts = bahman_cms_sort_by_list_priority($allProducts);

            $productLookup = [];
            foreach ($allProducts as $productItem) {
                $pid = (int) ($productItem['id'] ?? 0);
                if ($pid > 0) {
                    $productLookup[$pid] = $productItem;
                }
            }
            unset($allProducts);

            $companyCms = new CmsContent();
            $companyCms
                ->setType('company')
                ->setFields('title')
                ->setCount(-1);
            $companyList = $companyCms->execute();
            unset($companyCms);
            if (!is_array($companyList)) {
                $companyList = [];
            }
            $companyList = bahman_cms_sort_by_list_priority($companyList);
            $companyTitleById = [];
            foreach ($companyList as $comp) {
                $cid = (int) ($comp['id'] ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $companyTitleById[$cid] = trim((string) ($comp['values']['title'] ?? ''));
            }
PHP;

$newLoad = <<<'PHP'
            // Showroom exception: selected products/companies may be inactive or draft.
            $selectedProductIds = [];
            foreach ($showroomRaw as $showroomItem) {
                $productRaw = trim((string) ($showroomItem['values']['product'] ?? ''));
                if ($productRaw === '') {
                    continue;
                }
                foreach (explode(',', $productRaw) as $productIdRaw) {
                    $productIdRaw = trim((string) $productIdRaw);
                    if (ctype_digit($productIdRaw)) {
                        $selectedProductIds[] = (int) $productIdRaw;
                    }
                }
            }

            $allProducts = bahman_cms_load_contents_any_status(
                'product',
                $selectedProductIds,
                ['title', 'image', 'company', 'out_link']
            );
            $allProducts = bahman_cms_sort_by_list_priority($allProducts);

            $productLookup = [];
            $neededCompanyIds = [];
            foreach ($allProducts as $productItem) {
                $pid = (int) ($productItem['id'] ?? 0);
                if ($pid > 0) {
                    $productLookup[$pid] = $productItem;
                }
                $companyRaw = trim((string) ($productItem['values']['company'] ?? ''));
                if ($companyRaw === '') {
                    continue;
                }
                foreach (explode(',', $companyRaw) as $companyIdRaw) {
                    $companyIdRaw = trim((string) $companyIdRaw);
                    if (ctype_digit($companyIdRaw)) {
                        $neededCompanyIds[] = (int) $companyIdRaw;
                    }
                }
            }
            unset($allProducts, $selectedProductIds);

            $companyCms = new CmsContent();
            $companyCms
                ->setType('company')
                ->setFields('title')
                ->setCount(-1);
            $companyList = $companyCms->execute();
            unset($companyCms);
            if (!is_array($companyList)) {
                $companyList = [];
            }
            $companyList = bahman_cms_sort_by_list_priority($companyList);

            $loadedCompanyIds = [];
            foreach ($companyList as $comp) {
                $cid = (int) ($comp['id'] ?? 0);
                if ($cid > 0) {
                    $loadedCompanyIds[$cid] = true;
                }
            }
            $missingCompanyIds = [];
            foreach (array_unique($neededCompanyIds) as $neededCompanyId) {
                if ($neededCompanyId > 0 && empty($loadedCompanyIds[$neededCompanyId])) {
                    $missingCompanyIds[] = $neededCompanyId;
                }
            }
            if ($missingCompanyIds !== []) {
                $extraCompanies = bahman_cms_load_contents_any_status('company', $missingCompanyIds, ['title']);
                foreach ($extraCompanies as $extraCompany) {
                    $companyList[] = $extraCompany;
                }
                unset($extraCompanies);
            }
            unset($loadedCompanyIds, $missingCompanyIds, $neededCompanyIds);

            $companyTitleById = [];
            foreach ($companyList as $comp) {
                $cid = (int) ($comp['id'] ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $companyTitleById[$cid] = trim((string) ($comp['values']['title'] ?? ''));
            }
PHP;

if (strpos($cfg, 'Showroom exception: selected products/companies may be inactive or draft.') === false) {
    if (strpos($cfg, $oldLoad) === false) {
        fail('OLD_LOAD_MISS');
    }
    $cfg = str_replace($oldLoad, $newLoad, $cfg);
}

$oldCard = <<<'PHP'
                    $card = [
                        'id' => $pid,
                        'title' => $pTitle,
                        'image' => $pImage,
                    ];
PHP;
$newCard = <<<'PHP'
                    $card = [
                        'id' => $pid,
                        'title' => $pTitle,
                        'image' => $pImage,
                        'out_link' => bahman_cms_safe_href((string) ($productItem['values']['out_link'] ?? '')),
                    ];
PHP;

if (strpos($cfg, "'out_link' => bahman_cms_safe_href") === false) {
    if (substr_count($cfg, $oldCard) !== 1) {
        fail('CARD_COUNT_' . substr_count($cfg, $oldCard));
    }
    $cfg = str_replace($oldCard, $newCard, $cfg);
}

$phpBin = is_file('/opt/plesk/php/8.3/bin/php') ? '/opt/plesk/php/8.3/bin/php' : 'php';
$tmpCfg = '/tmp/bahman-showroom-config.php';
file_put_contents($tmpCfg, $cfg);
$lint = trim((string) shell_exec(escapeshellarg($phpBin) . ' -l ' . escapeshellarg($tmpCfg) . ' 2>&1'));
echo 'cfg_lint=' . $lint . "\n";
if (strpos($lint, 'No syntax errors') === false) {
    fail('CFG_LINT_FAIL');
}
echo 'cfg_cp=' . copyAsUser($fm, $user, $tmpCfg, $cfgPath) . "\n";
$cfgOut = (string) file_get_contents($cfgPath);
$cfgOk = strpos($cfgOut, 'function bahman_cms_load_contents_any_status') !== false
    && strpos($cfgOut, 'Showroom exception: selected products/companies may be inactive or draft.') !== false
    && strpos($cfgOut, "'out_link' => bahman_cms_safe_href") !== false;
echo 'cfg_ok=' . ($cfgOk ? '1' : '0') . ' bytes=' . strlen($cfgOut) . "\n";
@unlink($tmpCfg);
if (!$cfgOk) {
    fail('CFG_VERIFY_FAIL');
}

$jsSrc = (string) file_get_contents($res . '/showroom-outlink.js');
if ($jsSrc === '' || strpos($jsSrc, 'function productShowTarget') === false || strpos($jsSrc, 'showroomGalleryModal') === false) {
    fail('JS_SRC_FAIL');
}
$liveJs = (string) file_get_contents($jsPath);
if (strpos($liveJs, 'showroomGalleryModal') === false) {
    fail('LIVE_JS_NOT_MODAL');
}
$tmpJs = '/tmp/bahman-showroom-outlink.js';
file_put_contents($tmpJs, $jsSrc);
echo 'js_cp=' . copyAsUser($fm, $user, $tmpJs, $jsPath) . "\n";
$jsOut = (string) file_get_contents($jsPath);
$jsOk = strpos($jsOut, 'function productShowTarget') !== false
    && strpos($jsOut, 'data-out-link') !== false
    && strpos($jsOut, 'showroomGalleryModal') !== false
    && strlen($jsOut) === strlen($jsSrc);
echo 'js_ok=' . ($jsOk ? '1' : '0') . ' bytes=' . strlen($jsOut) . "\n";
@unlink($tmpJs);
if (!$jsOk) {
    fail('JS_VERIFY_FAIL');
}

foreach (glob('/var/www/vhosts/bahman.ir/httpdocs/templates_c/*showroom*') ?: [] as $file) {
    @unlink($file);
    echo 'unlink ' . basename($file) . "\n";
}

$page = trim((string) shell_exec('curl -s --max-time 30 -A "Mozilla/5.0" -H "Host: bahman.ir" "http://127.0.0.1/showroom?_=' . time() . '"'));
if ($page === '') {
    $page = trim((string) shell_exec('curl -s --max-time 30 -A "Mozilla/5.0" -H "Host: bahman.ir" "http://172.20.14.76/showroom?_=' . time() . '"'));
}
echo 'page_len=' . strlen($page) . "\n";
echo 'fatal=' . (stripos($page, 'Fatal error') !== false ? '1' : '0') . "\n";
if (preg_match('/id="showroomsData">(.*?)<\\/script>/s', $page, $m)) {
    $data = json_decode($m[1], true);
    $withOut = 0;
    $products = 0;
    if (is_array($data)) {
        foreach ($data as $showroom) {
            foreach (($showroom['companies'] ?? []) as $company) {
                foreach (($company['products'] ?? []) as $product) {
                    $products++;
                    if (!empty($product['out_link'])) {
                        $withOut++;
                    }
                }
            }
        }
    }
    echo 'products=' . $products . ' with_out_link=' . $withOut . "\n";
} else {
    echo "json_miss\n";
}

echo "DONE\n";