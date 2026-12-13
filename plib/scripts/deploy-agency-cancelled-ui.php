<?php
declare(strict_types=1);

$user = 'bmcars.bahman.ir_vzb4o368qoo';
$fm = '/opt/psa/admin/bin/filemng';
$root = '/var/www/vhosts/bahman.ir/httpdocs/templates/bahman';

function sh(string $cmd): string
{
    return trim((string) shell_exec($cmd . ' 2>&1'));
}

$tplPath = $root . '/agency.tpl';
$cssPath = $root . '/assets/agency-cards.css';
$tpl = file_get_contents($tplPath);

$old = <<<'SMARTY'
                                                            <div class="bottom-links{if $agency_statud eq '2' or $agency_statud eq 2} bottom-links--inline{/if}">
                                                                {if $agency_statud eq '2' or $agency_statud eq 2}
                                                                    <div class="agency-route-actions">
                                                                        <span class="agency-status-badge">لغو شده</span>
                                                                        {if !empty($agency_details)}
                                                                            {foreach $agency_details as $detail}
                                                                                {if is_array($detail) and isset($detail.status) and $detail.status eq 1 and isset($detail.value) and $detail.value|is_url}
                                                                                    <a href="{$detail.value}" class="link-map" target="_blank" rel="noopener">
                                                                                        مسیریابی {$detail.title|default: ''}
                                                                                        <img src="{$admin_setting.template_url}/images/icon/icon_directions.png" class="icon-road" alt="" width="18" height="18">
                                                                                    </a>
                                                                                {/if}
                                                                            {/foreach}
                                                                        {/if}
                                                                    </div>
                                                                {elseif !empty($agency_details)}
SMARTY;

$new = <<<'SMARTY'
                                                            <div class="bottom-links{if $agency_statud eq '2' or $agency_statud eq 2} bottom-links--cancelled{/if}">
                                                                {if $agency_statud eq '2' or $agency_statud eq 2}
                                                                    <span class="agency-status-badge">لغو شده</span>
                                                                {elseif !empty($agency_details)}
SMARTY;

if (strpos($tpl, 'bottom-links--cancelled') === false) {
    if (strpos($tpl, $old) === false) {
        echo json_encode(['ok' => false, 'error' => 'tpl pattern missing'], JSON_UNESCAPED_UNICODE);
        exit(1);
    }
    $tpl = str_replace($old, $new, $tpl);
    $tmpTpl = '/tmp/agency.tpl.cancelled-ui';
    file_put_contents($tmpTpl, $tpl);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpTpl) . ' ' . escapeshellarg($tplPath));
}

$css = file_get_contents($cssPath);
$marker = '/* agency cancelled: badge only */';
if (strpos($css, $marker) === false) {
    $css .= <<<'CSS'

/* agency cancelled: badge only */
.tab-system .tab-content .tab-pane .accordion-wrapper .accordion-item .left .bottom-links.bottom-links--cancelled {
  flex-direction: row;
  align-items: stretch;
  justify-content: flex-end;
  min-height: calc(10px + 10px + 14px * 1.2);
}

.accordion-item--cancelled .left .bottom-links {
  min-height: calc(10px + 10px + 14px * 1.2);
}

.bottom-links--cancelled .agency-status-badge {
  min-width: 120px;
}
CSS;
    $tmpCss = '/tmp/agency-cards.css.cancelled-ui';
    file_put_contents($tmpCss, $css);
    sh($fm . ' ' . escapeshellarg($user) . ' cp ' . escapeshellarg($tmpCss) . ' ' . escapeshellarg($cssPath));
}

$tpl = file_get_contents($tplPath);
$css = file_get_contents($cssPath);
echo json_encode([
    'ok' => strpos($tpl, 'bottom-links--cancelled') !== false && strpos($css, $marker) !== false,
    'has_route_in_cancelled' => strpos($tpl, 'agency-route-actions') !== false && preg_match('/cancelled[\s\S]{0,400}link-map/', $tpl) === 1,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);