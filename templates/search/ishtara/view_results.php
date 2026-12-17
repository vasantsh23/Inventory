<?php
/**
 * templates/search/ishtara/view_results.php — "Ishtara" layout for View
 * Cart and View (Selected): same look as Results (navy two-line buttons,
 * navy-header table with light-blue alternate rows).
 * Included by modules/user/view_results.php. Markup only.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true;

$hideFooterBar = true;
$bodyClass = 'ish ish-results compact-footer no-footer-gap';
$wideContent = true;
$rsCompany = (string)((get_setup() ?? [])['company'] ?? APP_NAME);
$btnClass = 'ish-tool';
require_once __DIR__ . '/../_parts/ishtara_bits.php';
require_once __DIR__ . '/../_parts/ishtara_cards.php';
require_once __DIR__ . '/../../../includes/results_buttons.php'; // Admin → Manage Tables → Results Buttons

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page rs-page ish-page ish-page--results">
        <div class="ish-tools">
            <h1 class="ish-view-title"><?= e($viewTitle) ?></h1>
            <?php
            // Buttons: shown / hidden, labelled and ordered in Admin → Manage Tables → Results Buttons.
            $tools = [
                'cart_excel'       => $total > 0 ? ish_button('exportExcelBtn', 'report', rb_label('cart_excel'), ' title="Excel of the selected stones"') : '',
                'cart_inquiry'     => $total > 0 ? ish_button('inquiryBtn', 'mail', rb_label('cart_inquiry')) : '',
                'cart_copy'        => $total > 0 ? ish_button('copyBtn', 'copy', rb_label('cart_copy')) : '',
                'cart_markup_copy' => $total > 0 ? ish_button('markupCopyBtn', 'percent', rb_label('cart_markup_copy')) : '',
                'cart_back'        => '<a class="ish-tool" href="' . e(asset_url('/modules/user/results.php')) . '"><span class="ish-tool-in">' . ish_icon('back') . ' ' . rb_label('cart_back') . '</span></a>',
                'cart_modify'      => '<a class="ish-tool" href="' . e(asset_url('/modules/user/diamond_search.php') . '?restore=1') . '"><span class="ish-tool-in">' . ish_icon('filter') . ' ' . rb_label('cart_modify') . '</span></a>',
                'cart_view_cart'   => ($cartEnabled && $showSelected) ? '<a class="ish-tool" href="' . e(asset_url('/modules/user/view_results.php')) . '"><span class="ish-tool-in">' . ish_icon('cart') . ' ' . rb_label('cart_view_cart') . '</span></a>' : '',
                'cart_clear'       => ($total > 0 && !$showSelected)
                    ? '<form method="post" action="' . e(asset_url('/modules/user/view_results.php')) . '" class="rs-inline-form" data-confirm="Clear your entire cart? This cannot be undone.">'
                      . '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '"><input type="hidden" name="action" value="clear_cart">'
                      . '<button type="submit" class="ish-tool"><span class="ish-tool-in">' . ish_icon('trash') . ' ' . rb_label('cart_clear') . '</span></button></form>'
                    : '',
            ];
            ?>
            <div class="ish-tool-row">
                <?= implode("\n                ", rb_sort($tools)) ?>
            </div>
        </div>

        <?php require __DIR__ . '/../_parts/view_forms.php'; ?>

        <?php if ($resultsError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($resultsError) ?></div>
        <?php elseif ($columns === []): ?>
            <div class="panel"><p class="panel-desc">No result columns are configured yet. An administrator can enable columns in the Results table (active = yes) to control what appears here.</p></div>
        <?php elseif ($total === 0): ?>
            <div class="panel"><p class="panel-desc"><?= !$showSelected ? 'Your cart is empty. Go to Results, tick some rows, and click "Add to Cart".' : 'No diamonds selected. Go to Results, tick some rows, and click "View (Selected)".' ?></p></div>
        <?php else: ?>
            <div class="ish-table">
                <?php render_results_table($columns, $rows, $mediaLinks, [
                    'total' => $total,
                    'toolbarExtra' => '<button type="button" class="rs-link-btn" id="clearSelectionBtn">Clear selection</button>',
                ]); ?>
            </div>
            <?php ish_render_cards($rows, $mediaLinks, $columns); /* phones: one card per stone */ ?>
        <?php endif; ?>
    </section>

    <?php if ($total > 0 && $columns !== [] && rb_on('cart_inquiry')) { require __DIR__ . '/../_parts/inquiry_modal.php'; } ?>
    <script src="<?= e(asset_url_versioned('/assets/js/memo_actions.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_fit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_toolbar.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/confirm_submit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_ishtara.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
