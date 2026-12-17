<?php
/**
 * templates/search/verdant/results.php — "Verdant" layout: tan serif
 * title with the stone count, "Your Selection" in five teal boxes
 * (pieces, carats, average discount, average price/ct, total price),
 * List / Grid view, a row of line icons, a light table with alternate
 * grey rows and boxed pagination. Included by modules/user/results.php
 * after it has prepared all the data. Markup only; button / form ids as
 * used by results_toolbar.js and memo_actions.js.
 * Styles: assets/css/search_verdant.css; the boxes, the header tick box
 * and the steppers: assets/js/search_verdant.js.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true;

$hideFooterBar = true;
$bodyClass = 'vd vd-results compact-footer no-footer-gap';
$wideContent = true;
$rsCompany = (string)((get_setup() ?? [])['company'] ?? APP_NAME);
$copyLabel = (strtok(trim($rsCompany), ' ') ?: 'Copy') . '-Copy';
$hasRows = $columns !== [] && $total > 0;
require_once __DIR__ . '/../_parts/verdant_bits.php';

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page rs-page vd-page">
        <h1 class="vd-title">Diamond Search Result (<?= number_format($total) ?>)</h1>
        <?php if ($appliedFilters !== []): ?>
            <p class="vd-filters">
                <?php foreach ($appliedFilters as $af): ?><span class="filter-tag"><strong><?= e($af['label']) ?>:</strong> <?= e($af['value']) ?></span><?php endforeach; ?>
            </p>
        <?php endif; ?>

        <?php vd_selection_boxes(); ?>

        <div class="vd-bar">
            <div class="vd-views">
                <?php if ($hasRows): ?>
                    <button type="button" class="vd-view" data-results-view="table" aria-pressed="true"><?= vd_icon('list') ?>List View</button>
                    <button type="button" class="vd-view" data-results-view="grid" aria-pressed="false"><?= vd_icon('grid') ?>Grid View</button>
                    <button type="button" class="vd-link" id="clearSelectionBtn">Clear selection</button>
                <?php endif; ?>
            </div>
            <div class="vd-tools">
                <?php if ($hasRows): ?>
                    <button type="button" class="vd-icon-btn" id="inquiryBtn" title="Inquiry for the selected stones" aria-label="Inquiry"><?= vd_icon('mail') ?></button>
                    <button type="button" class="vd-icon-btn" id="copyBtn" title="<?= e($copyLabel) ?> (selected)" aria-label="<?= e($copyLabel) ?>"><?= vd_icon('calc') ?></button>
                    <button type="button" class="vd-icon-btn" id="viewSelectedBtn" title="View selected" aria-label="View selected"><?= vd_icon('heart') ?></button>
                    <?php if ($cartEnabled): ?>
                        <button type="button" class="vd-icon-btn" id="addToCartBtn" title="Add the selected stones to the cart" aria-label="Add to cart"><?= vd_icon('cartplus') ?><span class="vd-badge" id="cartCountLabel"><?= (int)$cartCount ?></span></button>
                    <?php endif; ?>
                    <button type="button" class="vd-icon-btn" id="excelSelectBtn" title="Excel (selected)" aria-label="Excel (selected)"><?= vd_icon('xls') ?></button>
                <?php endif; ?>
                <?php if ($cartEnabled): ?>
                    <a class="vd-icon-btn" href="<?= e(asset_url('/modules/user/view_results.php')) ?>" title="View cart" aria-label="View cart"><?= vd_icon('cart') ?></a>
                <?php endif; ?>
                <?php if ($columns !== []): ?>
                    <a class="vd-icon-btn" href="?export=xlsx_all" title="Complete stock (Excel)" aria-label="Complete stock"><?= vd_icon('download') ?></a>
                <?php endif; ?>
                <a class="vd-btn vd-btn--solid vd-btn--sm" href="<?= e(asset_url('/modules/user/diamond_search.php') . '?restore=1') ?>">Modify Search <?= vd_icon('search') ?></a>
            </div>
        </div>

        <?php if ($canMemo && $resultsError === ''): ?>
            <div class="vd-memo">
                <?php $pickerClass = 'vd-customer'; require __DIR__ . '/../_parts/customer_picker.php'; ?>
                <button type="button" class="vd-btn vd-btn--line vd-btn--sm" id="memo1Btn">Memo-1</button>
                <button type="button" class="vd-btn vd-btn--line vd-btn--sm" id="memo3Btn">Memo-3</button>
                <a class="vd-btn vd-btn--line vd-btn--sm" href="<?= e(asset_url('/modules/user/customer_form.php?return=results')) ?>">+ Customer</a>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/../_parts/results_forms.php'; ?>

        <?php if ($resultsError !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($resultsError) ?></div>
        <?php elseif ($columns === []): ?>
            <div class="panel"><p class="panel-desc">No result columns are configured yet. An administrator can enable columns in the Results table (active = yes) to control what appears here.</p></div>
        <?php else: ?>
            <div class="vd-table">
                <?php render_results_table($columns, $rows, $mediaLinks, [
                    'total' => $total,
                    'persist' => true,
                    'reset' => $resetSelection,
                ]); ?>
            </div>
            <div class="vd-paging">
                <?php vd_pagination($page, $totalPages, fn($p) => '?page=' . $p); ?>
                <form class="rows-per-page" method="get" action="<?= e(asset_url('/modules/user/results.php')) ?>">
                    <label for="perPageSelect">Rows per page</label>
                    <select id="perPageSelect" name="per_page">
                        <?php foreach (rows_per_page_choices() as $opt): ?>
                            <option value="<?= (int)$opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= (int)$opt ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="page" value="1">
                </form>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($hasRows) { require __DIR__ . '/../_parts/inquiry_modal.php'; } ?>
    <script src="<?= e(asset_url_versioned('/assets/js/memo_actions.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_fit.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_toolbar.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/results_view_toggle.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_verdant.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
