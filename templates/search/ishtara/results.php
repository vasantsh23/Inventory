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
$copyLabel = 'Copy'; // label of the Copy button
$hasRows = $columns !== [] && $total > 0;
require_once __DIR__ . '/../_parts/ishtara_bits.php';
require_once __DIR__ . '/../_parts/ishtara_cards.php';

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page rs-page ish-page ish-page--results">
        <div class="ish-tools">
            <?php if ($canMemo && $resultsError === ''): ?>
                <div class="ish-memo">
                    <?php $pickerClass = 'ish-customer'; require __DIR__ . '/../_parts/customer_picker.php'; ?>
                    <?= ish_button('memo1Btn', 'memo', 'Memo-1') ?>
                    <?= ish_button('memo3Btn', 'memo', 'Memo-3') ?>
                    <a class="ish-tool" href="<?= e(asset_url('/modules/user/customer_form.php?return=results')) ?>"><span class="ish-tool-in"><?= ish_icon('user') ?> Add <br>Customer</span></a>
                </div>
            <?php endif; ?>
            <div class="ish-tool-row">
                <?php if ($hasRows): ?>
                    <?= ish_button('excelSelectBtn', 'report', 'Detailed <br>Report', ' title="Excel of the selected stones"') ?>
                <?php endif; ?>
                <?php if ($columns !== []): ?>
                    <a class="ish-tool" href="?export=xlsx_all" title="Excel of every stone found"><span class="ish-tool-in"><?= ish_icon('stock') ?> Complete <br>Stock</span></a>
                <?php endif; ?>
                <a class="ish-tool" href="<?= e(asset_url('/modules/user/diamond_search.php') . '?restore=1') ?>"><span class="ish-tool-in"><?= ish_icon('filter') ?> Modify <br>Filter</span></a>
                <?php if ($hasRows): ?>
                    <?= ish_button('viewSelectedBtn', 'eye', 'View <br>(Selected)') ?>
                    <?= ish_button('copyBtn', 'copy', e($copyLabel)) ?>
                    <?php if ($cartEnabled): ?>
                        <button type="button" class="ish-tool" id="addToCartBtn"><span class="ish-tool-in"><?= ish_icon('cart') ?> Add to Cart <br>(<span id="cartCountLabel"><?= (int)$cartCount ?></span>)</span></button>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($cartEnabled): ?>
                    <a class="ish-tool" href="<?= e(asset_url('/modules/user/view_results.php')) ?>"><span class="ish-tool-in"><?= ish_icon('cart') ?> View <br>Cart</span></a>
                <?php endif; ?>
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
            <?php if ($hasRows): ?>
                <button type="button" class="ish-sticky-view" data-ish-click="viewSelectedBtn">View(Selected)</button>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <script src="<?= e(asset_url_versioned('/assets/js/memo_actions.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_fit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_toolbar.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_ishtara.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
