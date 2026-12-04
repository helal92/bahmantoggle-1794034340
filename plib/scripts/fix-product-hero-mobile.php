<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$path = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/hero-media-fix.css';
$css = file_get_contents($path);
if ($css === false) {
    echo "READ_FAIL\n";
    exit(1);
}
$marker = '/* product hero mobile intrinsic */';
$block = <<<'CSS'


/* product hero mobile intrinsic */
@media screen and (max-width: 768px) {
  .hero_product {
    height: auto !important;
    min-height: 0 !important;
    background: #14356f;
  }

  .hero_product .card {
    height: auto !important;
    min-height: 0 !important;
    display: flex;
    flex-direction: column;
  }

  .hero_product .card .hero-video {
    position: relative !important;
    inset: auto !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    width: 100% !important;
    height: auto !important;
    flex: 0 0 auto;
    object-fit: unset;
  }

  .hero_product .card .hero-video .swiper,
  .hero_product .card .hero-video .swiper-wrapper,
  .hero_product .card .hero-video .swiper-slide {
    height: auto !important;
  }

  .hero_product .card .hero-video .swiper-slide .hero-media,
  .hero_product .card .hero-video .swiper-slide .hero-media-fallback {
    position: relative !important;
    inset: auto !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    display: block !important;
    width: 100% !important;
    height: auto !important;
    max-height: none !important;
    object-fit: contain !important;
    object-position: center center !important;
  }

  .hero_product .card .box {
    position: relative !important;
    inset: auto !important;
    top: auto !important;
    right: auto !important;
    bottom: auto !important;
    left: auto !important;
    width: 100% !important;
    height: auto !important;
    background: #14356f;
  }

  .hero_product .card .box .box-inner {
    height: auto !important;
    align-items: flex-start;
    padding-top: 8px;
    padding-bottom: 4px;
  }
}
CSS;

if (strpos($css, $marker) !== false) {
    $css = preg_replace('/\/\* product hero mobile intrinsic \*\/[\s\S]*\z/', '', $css);
    $css = rtrim($css) . $block;
} else {
    $css = rtrim($css) . $block;
}

$tmp = '/tmp/hero-media-fix.css.mobile';
file_put_contents($tmp, $css . "\n");
$cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($path) . ' 2>&1'));
echo "cp=$cp\n";
$out = file_get_contents($path);
echo (is_string($out) && strpos($out, $marker) !== false) ? "OK\n" : "VERIFY_FAIL\n";
shell_exec('rm -f /tmp/bahman_*.html 2>/dev/null');