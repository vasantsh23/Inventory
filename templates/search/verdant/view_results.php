<?php
/**
 * templates/search/verdant/view_results.php — "Verdant" layout for View
 * Cart and View (Selected): same look as Results (title with count,
 * "Your Selection" boxes, List / Grid, line icons, light table).
 * Included by modules/user/view_results.php. Markup only; ids as used by
 * results_toolbar.js / memo_actions.js.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true;

$hideFooterBar = true;
$bodyClass = 'vd vd-results compact-footer no-footer-gap';
$wideContent = true;
$rsCompany = (string)((get_setup() ?? [])['company'] ?? APP_NAME);
$copyLabel = (strtok(trim($rsCompany), ' ') ?: 'Copy') . '-Copy';
$btnClass = 'vd-btn vd-btn--solid vd-btn--sm';
require_once __DIR__ . '/../_parts/verdant_bits.php';

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page rs-page vd-page">
        <h1 class="vd-title"><?= $showSelected ? 'Selected Diamonds' : 'Your Cart' ?> (<?= number_format($total) ?>)</h1>

        <?php if ($total > 0): ?>
            <?php vd_selection_boxes(); ?>
        <?php endif; ?>

        <div class="vd-bar">
            <div class="vd-views">
                <?php if ($total > 0): ?>
                    <button type="button" class="vd-view" data-results-view="table" aria-pressed="true"><?= vd_icon('list') ?>List View</button>
                    <button type="button" class="vd-view" data-results-view="grid" aria-pressed="false"><?= vd_icon('grid') ?>Grid View</button>
                    <button type="button" class="vd-link" id="clearSelectionBtn">Clear selection</button>
                <?php endif; ?>
            </div>
            <div class="vd-tools">
                <?php if ($total > 0): ?>
                    <button type="button" class="vd-icon-btn" id="inquiryBtn" title="Inquiry for the selected stones" aria-label="Inquiry"><?= vd_icon('mail') ?></button>
                    <button type="button" class="vd-icon-btn" id="copyBtn" title="<?= e($copyLabel) ?> (selected)" aria-label="<?= e($copyLabel) ?>"><?= vd_icon('calc') ?></button>
                    <button type="button" class="vd-icon-btn" id="markupCopyBtn" title="Markup copy" aria-label="Markup copy"><?= vd_icon('percent') ?></button>
                    <button type="button" class="vd-icon-btn" id="exportExcelBtn" title="Excel (selected)" aria-label="Excel (selected)"><?= vd_icon('xls') ?></button>
                    <?php if (!$showSelected): ?>
                        <form method="post" action="<?= e(asset_url('/modules/user/view_results.php')) ?>" class="rs-inline-form" data-confirm="Clear your entire cart? This cannot be undone.">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="clear_cart">
                            <button type="submit" class="vd-icon-btn" title="Clear cart" aria-label="Clear cart"><?= vd_icon('trash') ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($cartEnabled && $showSelected): ?>
                    <a class="vd-icon-btn" href="<?= e(asset_url('/modules/user/view_results.php')) ?>" title="View cart" aria-label="View cart"><?= vd_icon('cart') ?></a>
                <?php endif; ?>
                <a class="vd-btn vd-btn--line vd-btn--sm" href="<?= e(asset_url('/modules/user/results.php')) ?>"><?= vd_icon('back') ?> Back to Results</a>
                <a class="vd-btn vd-btn--solid vd-btn--sm" href="<?= e(asset_url('/modules/user/diamond_search.php') . '?restore=1') ?>">Modify Search <?= vd_icon('search') ?></a>
            </div>
        </div>

        <?php require __DIR__ . '/../_parts/view_forms.php'; ?>

        <?php if ($resultsError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($resultsError) ?></div>
        <?php elseif ($columns === []): ?>
            <div class="panel"><p class="panel-desc">No result columns are configured yet. An administrator can enable columns in the Results table (active = yes) to control what appears here.</p></div>
        <?php elseif ($total === 0): ?>
            <div class="panel"><p class="panel-desc"><?= !$showSelected ? 'Your cart is empty. Go to Results, select some rows, and click the cart icon.' : 'No diamonds selected. Go to Results, tick some rows, and click View selected.' ?></p></div>
        <?php else: ?>
            <div class="vd-table">
                <?php render_results_table($columns, $rows, $mediaLinks, ['total' => $total]); ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($total > 0 && $columns !== []) { require __DIR__ . '/../_parts/inquiry_modal.php'; } ?>
    <script src="<?= e(asset_url_versioned('/assets/js/memo_actions.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_fit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_toolbar.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_view_toggle.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/confirm_submit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_verdant.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
