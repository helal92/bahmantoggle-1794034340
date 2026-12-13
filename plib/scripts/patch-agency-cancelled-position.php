<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$cssPath = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman/assets/agency-cards.css';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$css = file_get_contents($cssPath);
$marker = '/* agency cancelled: collapsed top / open bottom */';

if (strpos($css, $marker) !== false) {
    echo json_encode(['ok' => true, 'skipped' => true], JSON_UNESCAPED_UNICODE);
    exit(0);
}

$oldBlock = <<<'CSS'
/* agency cancelled: badge only */
.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item.accordion-item--cancelled {
  background: #fff4e8;
}

.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item .left .bottom-links.bottom-links--cancelled {
  flex-direction: column;
  align-items: stretch;
  justify-content: flex-end;
  min-height: calc(2 * (10px + 10px + 14px * 1.2) + 8px);
}

.accordion-item--cancelled .left .bottom-links {
  min-height: calc(2 * (10px + 10px + 14px * 1.2) + 8px);
}

.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item .left .bottom-links.bottom-links--cancelled .agency-status-badge {
  width: 100%;
  min-width: 0;
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
}
CSS;

$newBlock = <<<'CSS'
/* agency cancelled: badge only */
.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item.accordion-item--cancelled {
  background: #fff4e8;
}

/* agency cancelled: collapsed top / open bottom */
.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item .left .bottom-links.bottom-links--cancelled {
  flex-direction: column;
  align-items: stretch;
  justify-content: flex-start;
  min-height: calc(2 * (10px + 10px + 14px * 1.2) + 8px);
}

.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item.open .left .bottom-links.bottom-links--cancelled {
  min-height: 0;
}

.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item .left .bottom-links.bottom-links--cancelled .agency-status-badge {
  width: 100%;
  min-width: 0;
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-sizing: border-box;
}
CSS;

if (strpos($css, $oldBlock) === false) {
    echo json_encode(['ok' => false, 'error' => 'block not found'], JSON_UNESCAPED_UNICODE);
    exit(1);
}

$css = str_replace($oldBlock, $newBlock, $css);
$tmp = '/tmp/agency-cards.css.cancelled-position';
file_put_contents($tmp, $css);
sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cssPath));

$css = file_get_contents($cssPath);
echo json_encode([
    'ok' => strpos($css, $marker) !== false
        && strpos($css, 'justify-content: flex-start') !== false
        && strpos($css, '.accordion-item--cancelled .left .bottom-links') === false,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);