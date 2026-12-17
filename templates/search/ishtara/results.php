<?php
/**
 * templates/search/ishtara/results.php — "Ishtara" layout: navy
 * two-line buttons at the top right, "Total Stones : N", a bordered
 * table with a navy header and alternate light-blue rows, Arial text,
 * "Total Pages / Records Per Page / 1 2 3" underneath.
 * Included by modules/user/results.php after it has prepared all the
 * data. Markup only; ids as used by results_toolbar.js / memo_actions.js.
 * Styles: assets/css/search_ishtara.css; header Select All:
 * assets/js/search_ishtara.js.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true;

$hideFooterBar = true;
$bodyClass = 'ish ish-results compact-footer no-footer-gap';
$wideContent = true;
$rsCompany = (string)((get_setup() ?? [])['company'] ?? APP_NAME);
$hasRows = $columns !== [] && $total > 0;
require_once __DIR__ . '/../_parts/ishtara_bits.php';
require_once __DIR__ . '/../_parts/ishtara_cards.php';
require_once __DIR__ . '/../../../includes/results_buttons.php'; // Admin → Manage Tables → Results Buttons

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page rs-page ish-page ish-page--results">
        <?php
        // Buttons: shown / hidden, labelled and ordered in Admin → Manage Tables → Results Buttons.
        $memoOn = $canMemo && $resultsError === '';
        $tools = [
            'detailed_report' => $hasRows ? ish_button('excelSelectBtn', 'report', rb_label('detailed_report'), ' title="Excel of the selected stones"') : '',
            'complete_stock'  => $columns !== [] ? '<a class="ish-tool" href="?export=xlsx_all" title="Excel of every stone found"><span class="ish-tool-in">' . ish_icon('stock') . ' ' . rb_label('complete_stock') . '</span></a>' : '',
            'modify_filter'   => '<a class="ish-tool" href="' . e(asset_url('/modules/user/diamond_search.php') . '?restore=1') . '"><span class="ish-tool-in">' . ish_icon('filter') . ' ' . rb_label('modify_filter') . '</span></a>',
            'view_selected'   => $hasRows ? ish_button('viewSelectedBtn', 'eye', rb_label('view_selected')) : '',
            'inquiry'         => $hasRows ? ish_button('inquiryBtn', 'mail', rb_label('inquiry')) : '',
            'copy'            => $hasRows ? ish_button('copyBtn', 'copy', rb_label('copy')) : '',
            'add_to_cart'     => ($hasRows && $cartEnabled) ? '<button type="button" class="ish-tool" id="addToCartBtn"><span class="ish-tool-in">' . ish_icon('cart') . ' ' . rb_label('add_to_cart') . ' <br>(<span id="cartCountLabel">' . (int)$cartCount . '</span>)</span></button>' : '',
            'view_cart'       => $cartEnabled ? '<a class="ish-tool" href="' . e(asset_url('/modules/user/view_results.php')) . '"><span class="ish-tool-in">' . ish_icon('cart') . ' ' . rb_label('view_cart') . '</span></a>' : '',
        ];
        $memoTools = [
            'memo1'        => $memoOn ? ish_button('memo1Btn', 'memo', rb_label('memo1')) : '',
            'memo3'        => $memoOn ? ish_button('memo3Btn', 'memo', rb_label('memo3')) : '',
            'add_customer' => $memoOn ? '<a class="ish-tool" href="' . e(asset_url('/modules/user/customer_form.php?return=results')) . '"><span class="ish-tool-in">' . ish_icon('user') . ' ' . rb_label('add_customer') . '</span></a>' : '',
        ];
        ?>
        <div class="ish-tools">
            <?php if ($memoOn): ?>
                <div class="ish-memo">
                    <?php $pickerClass = 'ish-customer'; require __DIR__ . '/../_parts/customer_picker.php'; ?>
                    <?= implode("\n", rb_sort($memoTools)) ?>
                </div>
            <?php endif; ?>
            <div class="ish-tool-row">
                <?= implode("\n                ", rb_sort($tools)) ?>
            </div>
        </div>

        <?php require __DIR__ . '/../_parts/results_forms.php'; ?>

        <?php if ($resultsError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($resultsError) ?></div>
        <?php elseif ($columns === []): ?>
            <div class="panel"><p class="panel-desc">No result columns are configured yet. An administrator can enable columns in the Results table (active = yes) to control what appears here.</p></div>
        <?php else: ?>
            <?php
            $filterTags = '';
            if ($appliedFilters !== []) {
                $filterTags = '<div class="results-applied-filters">';
                foreach ($appliedFilters as $af) {
                    $filterTags .= '<span class="filter-tag"><strong>' . e($af['label']) . ':</strong> ' . e($af['value']) . '</span>';
                }
                $filterTags .= '</div>';
            }
            ?>
            <div class="ish-table">
                <?php render_results_table($columns, $rows, $mediaLinks, [
                    'total' => $total,
                    'persist' => true,
                    'reset' => $resetSelection,
                    'toolbarExtra' => '<button type="button" class="rs-link-btn" id="clearSelectionBtn">Clear selection</button>' . $filterTags,
                ]); ?>
            </div>
            <?php ish_render_cards($rows, $mediaLinks, $columns); /* phones: one card per stone */ ?>
            <?php ish_pager($page, $totalPages, $perPage, asset_url('/modules/user/results.php')); ?>
            <?php if ($hasRows && rb_on('view_selected') && rb_on('phone_view_bar')): ?>
                <button type="button" class="ish-sticky-view" data-ish-click="viewSelectedBtn"><?= rb_label('phone_view_bar', false) ?></button>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($hasRows && rb_on('inquiry')) { require __DIR__ . '/../_parts/inquiry_modal.php'; } ?>
    <script src="<?= e(asset_url_versioned('/assets/js/memo_actions.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_fit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_toolbar.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_ishtara.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
