<?php
declare(strict_types=1);

$fm = is_file('/usr/local/psa/admin/bin/filemng') ? '/usr/local/psa/admin/bin/filemng' : '/opt/psa/admin/bin/filemng';
$user = 'bmcars.bahman.ir_vzb4o368qoo';
$path = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/index.css';
$css = file_get_contents($path);
if ($css === false) {
    echo "READ_FAIL\n";
    exit(1);
}
$marker = '/* feature highlights mobile stack */';
if (strpos($css, $marker) !== false) {
    echo "ALREADY\n";
    exit(0);
}
$css .= <<<'CSS'


/* feature highlights mobile stack */
@media screen and (max-width: 768px) {
  .feature_highlights .card {
    display: flex !important;
    flex-direction: column;
    overflow: visible !important;
    margin-bottom: 0;
    padding-bottom: 0;
  }

  .feature_highlights .card .feature_wrapper {
    white-space: normal !important;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding-inline: 20px !important;
    padding-block: 28px !important;
    gap: 20px;
    border-inline: 0 !important;
    border-bottom: 1px solid #e2e2e2;
  }

  .feature_highlights .card .feature_wrapper:last-child {
    border-bottom: 0;
  }

  .feature_highlights .card .feature_wrapper .top {
    gap: 16px;
    width: 100%;
  }

  .feature_highlights .card .feature_wrapper .top .box_image {
    max-width: 180px;
  }

  .feature_highlights .card .feature_wrapper .top .box_image .img {
    width: 100%;
    height: auto;
    object-fit: contain;
  }

  .feature_highlights .card .feature_wrapper .top .content {
    min-width: 0 !important;
    width: 100%;
  }

  .feature_highlights .card .feature_wrapper .top .content .title,
  .feature_highlights .card .feature_wrapper .top .content .desc {
    white-space: normal !important;
    overflow-wrap: anywhere;
  }

  .feature_highlights .card .feature_wrapper > .link {
    padding: 12px 28px;
    max-width: 100%;
    box-sizing: border-box;
    text-align: center;
  }
}
CSS;
$tmp = '/tmp/index.css.feature-mobile';
file_put_contents($tmp, $css);
$cp = trim((string) shell_exec($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($path) . ' 2>&1'));
echo "cp=$cp\n";
$out = file_get_contents($path);
echo (is_string($out) && strpos($out, $marker) !== false) ? "OK\n" : "VERIFY_FAIL\n";
shell_exec('rm -f /tmp/bahman_*.html /tmp/bahman_home_page_v4.html 2>/dev/null');