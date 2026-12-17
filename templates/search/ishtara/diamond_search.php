<?php
/**
 * templates/search/ishtara/diamond_search.php — "Ishtara" layout:
 * white page, one bordered card, navy (#213c7f) label bars on the left
 * of every filter, grey-blue (#d7dce8) square-cornered option buttons
 * with a navy outline (navy when chosen), square shape tiles, navy
 * RESET FILTERS / SUBMIT, Arial throughout. Cut / Polish / Sym on the
 * left with Fluorescence / Certification beside them.
 * Included by modules/user/diamond_search.php after it has prepared all
 * the data. Markup only. Styles: assets/css/search_ishtara.css (body.ish).
 *
 * Keeps the hooks diamond_search.js uses: #dsForm,
 * .ds-section[data-fldname], .ds-label-col (per-filter ↺ Reset),
 * .ds-pill, .ds-shape-btn, .ds-selected, .ds-visually-hidden-input,
 * #dsResetBtn, #dsAdvancedToggleBtn, #dsAdvancedPanel.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true; // header.php: print this template's colours + preview bar

/** Full-width rows: Shape, Carat, Color, Clarity, fancy colours, and any long option list.
 * Short lists (Location, Availability, Cut …) go two to a row. */
function ish_is_wide(array $section): bool
{
    if ($section['kind'] === 'shape' || in_array($section['fldname'], ['Weight', 'Color', 'Clarity', 'NatFancyColor', 'NatFancyColorIntensity'], true)) {
        return true;
    }
    return in_array($section['kind'], ['pill', 'checkbox_grid'], true) && count($section['options'] ?? []) > 8;
}

/** One filter row: navy label bar, then its options. */
function ish_render_section(array $section, array $priorFilters, bool $hasPriorFilters): void
{
    $fld = $section['fldname'];
    $label = ds_format_label($section['label']);
    $wide = ish_is_wide($section);
    // Color / Clarity style rows: buttons share the row width equally
    $stretch = $wide && $section['kind'] !== 'shape' && $fld !== 'Weight' && count($section['options'] ?? []) >= 6;
    ?>
    <div class="ds-section ish-row<?= $wide ? ' ish-row--wide' : '' ?><?= $fld === 'Weight' ? ' ish-row--carat' : '' ?>" data-fldname="<?= e($fld) ?>"<?= !empty($section['range']) ? ' data-range="1"' : '' ?>>
        <div class="ds-label-col ish-label-col">
            <h2 class="ds-section-title ish-label"><?= e($label) ?></h2>
            <?php if ($fld === 'Weight'): ?>
                <button type="button" class="ds-section-reset-btn ish-small-btn" data-reset-section="Weight">Reset <?= e($label) ?>s</button>
            <?php endif; ?>
        </div>

        <div class="ish-options">
        <?php if ($section['kind'] === 'checkbox'): ?>
            <div class="ish-pills">
                <label class="ds-pill<?= !empty($priorFilters[$fld]) ? ' ds-selected' : '' ?>">
                    <input type="checkbox" name="f[<?= e($fld) ?>]" value="1" class="ds-visually-hidden-input" <?= !empty($priorFilters[$fld]) ? 'checked' : '' ?>>
                    YES
                </label>
            </div>

        <?php elseif ($section['kind'] === 'range' || $section['kind'] === 'generic_range'): ?>
            <div class="ish-range">
                <input type="number" step="any" placeholder="0.00" class="ds-range-input" aria-label="<?= e($label) ?> from" name="f[<?= e($fld) ?>_from]" value="<?= e((string)($priorFilters[$fld . '_from'] ?? '')) ?>">
                <input type="number" step="any" placeholder="99.99" class="ds-range-input" aria-label="<?= e($label) ?> to" name="f[<?= e($fld) ?>_to]" value="<?= e((string)($priorFilters[$fld . '_to'] ?? '')) ?>">
            </div>

        <?php elseif ($section['kind'] === 'generic_text'): ?>
            <div class="ish-range">
                <input type="text" class="ds-range-input ds-text-input" aria-label="<?= e($label) ?>" name="f[<?= e($fld) ?>_text]" value="<?= e((string)($priorFilters[$fld . '_text'] ?? '')) ?>">
            </div>

        <?php elseif ($section['options'] === []): ?>
            <p class="ish-empty">No options configured yet.</p>

        <?php elseif ($section['kind'] === 'shape'): ?>
            <div class="ish-shapes">
                <?php foreach ($section['options'] as $opt):
                    $checkedAttr = ds_option_was_checked($section, $opt, $priorFilters, $hasPriorFilters) ? 'checked' : '';
                    $isAllOpt = strcasecmp($opt['label'], 'all') === 0;
                    $hasImg = !$isAllOpt && !empty($opt['image']);
                ?>
                    <label class="ds-shape-btn ish-shape<?= $checkedAttr ? ' ds-selected' : '' ?><?= $isAllOpt ? ' ish-shape--all' : '' ?><?= $hasImg ? ' ish-shape--img' : '' ?>" title="<?= e($isAllOpt ? 'All shapes' : $opt['label']) ?>">
                        <input type="checkbox" name="f[<?= e($fld) ?>][]" value="<?= e(ds_option_submit_value($section, $opt)) ?>" class="ds-visually-hidden-input" <?= $checkedAttr ?>>
                        <?php if ($isAllOpt): ?>
                            <span class="ish-shape-all">ALL</span>
                        <?php elseif ($hasImg): ?>
                            <img src="<?= e($opt['image']) ?>" alt="" loading="lazy">
                            <span class="ish-shape-name"><?= e($opt['label']) ?></span>
                        <?php else: ?>
                            <span class="ish-shape-text"><?= e($opt['label']) ?></span>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </div>

        <?php else: /* pill and checkbox_grid */ ?>
            <div class="ish-carat-wrap">
                <div class="ish-pills<?= $stretch ? ' ish-pills--fill' : '' ?><?= $fld === 'Weight' ? ' ish-pills--carat' : '' ?>">
                    <?php foreach ($section['options'] as $opt):
                        $checkedAttr = ds_option_was_checked($section, $opt, $priorFilters, $hasPriorFilters) ? 'checked' : '';
                        // Color "Fancy" excludes the other colours; Lab OTH / NOCERT stand alone (diamond_search.js).
                        $isColorFancyOpt = ($fld === 'Color' && strcasecmp($opt['label'], 'fancy') === 0);
                        $isExclusiveOpt = ($fld === 'Lab' && in_array(strtoupper(trim((string)$opt['value'])), ['OTH', 'NOCERT'], true));
                    ?>
                        <label class="ds-pill<?= $checkedAttr ? ' ds-selected' : '' ?>">
                            <input type="checkbox" name="f[<?= e($fld) ?>][]" value="<?= e(ds_option_submit_value($section, $opt)) ?>" class="ds-visually-hidden-input" <?= $checkedAttr ?> <?= $isColorFancyOpt ? 'data-color-fancy="1"' : '' ?> <?= $isExclusiveOpt ? 'data-exclusive="1"' : '' ?>>
                            <?= e($opt['label']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if ($fld === 'Weight'): ?>
                    <div class="ish-range ish-range--carat">
                        <input type="number" step="0.01" min="0" placeholder="0.00" class="ds-range-input" aria-label="<?= e($label) ?> from" name="f[Weight_from]" value="<?= e((string)($priorFilters['Weight_from'] ?? '')) ?>">
                        <input type="number" step="0.01" min="0" placeholder="99.99" class="ds-range-input" aria-label="<?= e($label) ?> to" name="f[Weight_to]" value="<?= e((string)($priorFilters['Weight_to'] ?? '')) ?>">
                    </div>
                <?php endif; ?>
            </div>
            <?= ds_section_extras($section, $priorFilters) /* e.g. Nat Fancy Color "Exact" */ ?>
        <?php endif; ?>
        </div>
    </div>
    <?php
}

/** 3 EX / 3 VG / 3EX-VG row under Sym (f[CPS3][]), no label bar. */
function ish_render_presets(array $priorFilters): void
{
    $priorPreset = (array)($priorFilters['CPS3'] ?? []);
    ?>
    <div class="ds-section ish-row ish-row--presets" data-fldname="CPS3" data-no-reset>
        <div class="ish-label-col ish-label-col--empty" aria-hidden="true"></div>
        <div class="ish-options">
            <div class="ish-pills" role="group" aria-label="Cut, Polish and Symmetry shortcuts">
                <?php foreach (['EX' => '3 EX', 'VG' => '3 VG', 'EXVG' => '3EX-VG'] as $val => $text):
                    $on = in_array($val, $priorPreset, true);
                ?>
                    <label class="ds-pill<?= $on ? ' ds-selected' : '' ?>">
                        <input type="checkbox" name="f[CPS3][]" value="<?= e($val) ?>" class="ds-visually-hidden-input" data-preset="1" <?= $on ? 'checked' : '' ?>>
                        <?= e($text) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}

/**
 * All filters in page order. Wide filters are full rows; each run of
 * short filters becomes two columns — Cut / Polish / Sym (+ 3 EX row)
 * on the left, the others (Fluorescence, Certification …) on the right.
 */
function ish_render_list(array $list, array $priorFilters, bool $hasPriorFilters, array $pageFldnames): void
{
    $withPresets = in_array('CutGrade', $pageFldnames, true) && in_array('Polish', $pageFldnames, true) && in_array('Symmetry', $pageFldnames, true);
    $leftSet = ['CutGrade', 'Polish', 'Symmetry'];
    $run = [];
    $flush = function () use (&$run, $priorFilters, $hasPriorFilters, $withPresets, $leftSet): void {
        if ($run === []) {
            return;
        }
        $left = array_values(array_filter($run, fn($s) => in_array($s['fldname'], $leftSet, true)));
        $right = array_values(array_filter($run, fn($s) => !in_array($s['fldname'], $leftSet, true)));
        if ($left === []) { // no Cut / Polish / Sym here: split evenly
            $half = (int)ceil(count($right) / 2);
            [$left, $right] = [array_slice($right, 0, $half), array_slice($right, $half)];
        }
        echo '<div class="ish-cols">';
        foreach ([$left, $right] as $i => $col) {
            echo '<div class="ish-col' . ($i === 1 ? ' ish-col--right' : '') . '">';
            foreach ($col as $section) {
                ish_render_section($section, $priorFilters, $hasPriorFilters);
                if ($section['fldname'] === 'Symmetry' && $withPresets) {
                    ish_render_presets($priorFilters);
                }
            }
            echo '</div>';
        }
        echo '</div>';
        $run = [];
    };
    foreach ($list as $section) {
        if (ish_is_wide($section)) {
            $flush();
            ish_render_section($section, $priorFilters, $hasPriorFilters);
        } else {
            $run[] = $section;
        }
    }
    $flush();
}

$pageTitle = 'Diamond Search';
$pageSubtitle = '';
$activeNav = 'diamond_search';
$bodyClass = 'ish ish-search compact-footer no-footer-gap';
$wideContent = true;
$hideFooterBar = true;

$pageFldnames = array_merge(array_column($sections, 'fldname'), array_column($advancedSections, 'fldname'));

// "File: … Last Update: …" from the latest Diamond Data Upload, if any.
$ishUpload = '';
$latestUpload = get_latest_upload_log();
if ($latestUpload !== null) {
    $fmt = function (?string $date, ?string $time): string {
        if (!$date) {
            return '—';
        }
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $date . ' ' . ($time ?: '00:00:00'));
        return $dt ? $dt->format('Y-m-d \a\t H:i:s T') : $date;
    };
    $ishUpload = 'File:' . $fmt($latestUpload['upldfile_date'] ?? null, $latestUpload['upldfile_time'] ?? null)
        . ' Last Update: ' . $fmt($latestUpload['data_uplddate'] ?? null, $latestUpload['data_upldtime'] ?? null);
}

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page ish-page">
        <form method="post" action="<?= e(asset_url('/modules/user/results.php')) ?>" id="dsForm" class="ish-card">
            <div class="ish-top">
                <span class="ish-update"><?= e($ishUpload) ?></span>
                <button type="button" class="ish-btn" id="dsResetBtn">RESET FILTERS</button>
            </div>

            <?php if ($sections === [] && $advancedSections === []): ?>
                <p class="ish-empty">No filters are currently active. An administrator can enable filter fields from the Diamond Search Fields table, and add options to the relevant lookup tables (Shape, Color, Clarity, Cut, Polish, Symmetry, Fluorescence, Lab).</p>
            <?php endif; ?>

            <?php ish_render_list($sections, $priorFilters, $hasPriorFilters, $pageFldnames); ?>

            <?php if ($advancedSections !== []): ?>
                <div class="ish-advanced-row">
                    <button type="button" class="ish-btn ish-btn--small" id="dsAdvancedToggleBtn" aria-expanded="<?= $advancedStartsOpen ? 'true' : 'false' ?>" aria-controls="dsAdvancedPanel">ADVANCED FILTER</button>
                </div>
                <div class="ish-advanced" id="dsAdvancedPanel" <?= $advancedStartsOpen ? '' : 'hidden' ?>>
                    <?php ish_render_list($advancedSections, $priorFilters, $hasPriorFilters, $pageFldnames); ?>
                </div>
            <?php endif; ?>

            <?php if ($sections !== [] || $advancedSections !== []): ?>
                <div class="ish-submit-row">
                    <button type="submit" class="ish-submit">SUBMIT</button>
                </div>
            <?php endif; ?>
        </form>
    </section>

    <script src="<?= e(asset_url_versioned('/assets/js/diamond_search.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_ishtara.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
