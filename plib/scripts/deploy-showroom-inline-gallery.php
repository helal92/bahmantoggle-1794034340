<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$inlineGallery = <<<'HTML'
        <section class="showroom-gallery-section" id="showroomGallery" aria-labelledby="showroom-gallery-title" hidden>
            <section class="pgallery showroom-gallery-section__pgallery" id="section-gallery" data-pgallery-manual="1" aria-label="گالری نمایشگاه">
                <div class="container">
                    <div class="pgallery__inner">
                        <div class="pgallery__header">
                            <h2 class="pgallery__title" id="showroomGalleryTitle">گالری</h2>
                            <div class="pgallery__tabs" role="tablist" aria-label="دسته‌بندی گالری" id="showroomGalleryTabs">
                                <button type="button" class="pgallery__tab is-active" role="tab" aria-selected="true" data-pgallery-tab="all">همه</button>
                                <button type="button" class="pgallery__tab" role="tab" aria-selected="false" data-pgallery-tab="images" hidden>تصاویر</button>
                                <button type="button" class="pgallery__tab" role="tab" aria-selected="false" data-pgallery-tab="videos" hidden>فیلم‌ها</button>
                            </div>
                        </div>

                        <div class="pgallery__body">
                            <aside class="pgallery__thumbs" aria-label="تصاویر بندانگشتی">
                                <button type="button" class="pgallery__thumbs-nav pgallery__thumbs-nav--prev" aria-label="تصاویر قبلی" hidden>
                                    <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 15l6-6 6 6"/></svg>
                                </button>
                                <div class="pgallery__thumbs-track" data-pgallery-track id="showroomGalleryThumbs"></div>
                                <button type="button" class="pgallery__thumbs-nav pgallery__thumbs-nav--next" aria-label="تصاویر بعدی">
                                    <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9l6 6 6-6"/></svg>
                                </button>
                            </aside>

                            <div class="pgallery__main">
                                <img class="pgallery__main-media pgallery__main-media--image" data-pgallery-main-image alt="" decoding="async">
                                <video class="pgallery__main-media pgallery__main-media--video" data-pgallery-main-video controls playsinline hidden></video>
                                <button type="button" class="pgallery__fullscreen" data-pgallery-fullscreen aria-label="نمایش تمام‌صفحه">
                                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <path d="M8 3H3v5M16 3h5v5M8 21H3v-5M16 21h5v-5"/>
                                    </svg>
                                </button>
                                <a class="pgallery__fancy-trigger" data-pgallery-fancy href="#" hidden aria-hidden="true"></a>
                            </div>

                            <div class="pgallery__meta">
                                <p class="pgallery__caption" data-pgallery-caption></p>
                                <div class="pgallery__counter" data-pgallery-counter aria-live="polite">
                                    <span data-pgallery-index>1</span>
                                    <span class="pgallery__counter-sep">/</span>
                                    <span data-pgallery-total>1</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </section>

HTML;

$tplPath = $root . '/showroom.tpl';
$tpl = file_get_contents($tplPath);

if (strpos($tpl, 'id="showroomGallery"') === false || strpos($tpl, 'showroom-gallery-modal') !== false) {
    if (preg_match('/\s*<div class="showroom-gallery-modal"[\s\S]*?<\/div>\s*\n\s*<footer/s', $tpl)) {
        $tpl = preg_replace(
            '/\s*<div class="showroom-gallery-modal"[\s\S]*?<\/div>\s*\n(\s*<footer)/s',
            "\n" . $inlineGallery . '$1',
            $tpl,
            1
        );
    } else {
        $tpl = preg_replace(
            '/(\s*<\/section>\s*\n\s*<section class="showroom-products-section")/s',
            "\n" . $inlineGallery . '$1',
            $tpl,
            1
        );
    }
    $tmpTpl = '/tmp/showroom.tpl.inline-gallery';
    file_put_contents($tmpTpl, $tpl);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpTpl) . ' ' . escapeshellarg($tplPath));
}

$jsSrc = dirname(__DIR__) . '/assets/showroom.js';
foreach (glob('/usr/local/psa/var/modules/*/plib/assets/showroom.js') ?: [] as $c) {
    if (is_readable($c)) {
        $jsSrc = $c;
        break;
    }
}
$jsDest = $root . '/assets/showroom.js';
if (is_readable($jsSrc)) {
    $tmpJs = '/tmp/showroom.js.inline-gallery';
    file_put_contents($tmpJs, file_get_contents($jsSrc));
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpJs) . ' ' . escapeshellarg($jsDest));
}

$cssPath = $root . '/assets/showroom.css';
$css = file_get_contents($cssPath);
$marker = '/* showroom inline gallery section */';
if (strpos($css, $marker) === false) {
    $css .= <<<'CSS'

/* showroom inline gallery section */
.showroom-gallery-section[hidden] {
  display: none !important;
}

.showroom-gallery-section {
  margin: 8px 0 0;
}

.showroom-gallery-section__pgallery.pgallery {
  padding: 28px 0 40px;
}

.showroom-btn--gallery {
  display: none !important;
}
CSS;
    $tmpCss = '/tmp/showroom.css.inline-gallery';
    file_put_contents($tmpCss, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath));
}

$tpl = file_get_contents($tplPath);
$js = file_get_contents($jsDest);
$verify = [
    'tpl_section' => strpos($tpl, 'showroom-gallery-section') !== false && strpos($tpl, 'showroom-gallery-modal') === false,
    'js_render' => strpos($js, 'renderGallerySection') !== false,
    'js_no_gallery_btn' => strpos($js, 'showroom-btn--gallery') === false,
    'css_inline' => strpos(file_get_contents($cssPath), $marker) !== false,
];

echo json_encode(['ok' => !in_array(false, $verify, true), 'verify' => $verify], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);