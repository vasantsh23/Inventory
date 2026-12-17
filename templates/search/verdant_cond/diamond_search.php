<?php
/**
 * templates/search/verdant_cond/diamond_search.php — "Verdant-cond"
 * layout: a copy of Verdant's Diamond Search (same colours, fonts,
 * round shape icons, rounded pills, two filters per row) made compact
 * so the whole form fits the browser window without scrolling:
 *   - the title sits on the same row as the Stone ID search and buttons;
 *   - smaller spacing, shape icons and option buttons
 *     (assets/css/search_verdant_cond.css, body.vd-cond);
 *   - assets/js/search_verdant_cond.js shrinks the form a little more if
 *     the window is still too short (e.g. a laptop screen).
 * Results / View Cart are Verdant's own pages.
 * Included by modules/user/diamond_search.php after it has prepared all
 * the data. Markup only.
 *
 * Keeps the hooks diamond_search.js uses: #dsForm,
 * .ds-section[data-fldname], .ds-section-head (per-filter Reset),
 * .ds-pill, .ds-shape-btn, .ds-selected, .ds-visually-hidden-input,
 * #dsResetBtn, #dsAdvancedToggleBtn, #dsAdvancedPanel.
 */
declare(strict_types=1);
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
$searchTemplatePage = true; // header.php: print this template's colours + preview bar

/** Filters shown as tick boxes (Location, Availability …) instead of pills. */
function vd_is_check_section(array $section): bool
{
    return $section['kind'] === 'checkbox'
        || in_array(strtolower($section['fldname']), ['location', 'avail', 'availability'], true);
}

/** Full-width filters: Shape, Carat, Color and the fancy colours. */
function vd_is_full(array $section): bool
{
    return $section['kind'] === 'shape'
        || in_array($section['fldname'], ['Weight', 'Color', 'NatFancyColor', 'NatFancyColorIntensity'], true);
}

/** − [box] + number field (Price / Amount style). */
function vd_stepper(string $name, string $value, string $placeholder, string $aria, string $step): string
{
    return '<span class="vd-step">'
        . '<button type="button" class="vd-step-btn" data-vd-step="-1" tabindex="-1" aria-label="Less">&minus;</button>'
        . '<input type="number" step="' . e($step) . '" class="ds-range-input" name="' . e($name) . '" value="' . e($value) . '" placeholder="' . e($placeholder) . '" aria-label="' . e($aria) . '">'
        . '<button type="button" class="vd-step-btn" data-vd-step="1" tabindex="-1" aria-label="More">+</button>'
        . '</span>';
}

/**
 * One filter: uppercase label, then its options.
 * $headExtra: HTML added to the right of the label (e.g. Colorless / Fancy).
 */
function vd_render_section(array $section, array $priorFilters, bool $hasPriorFilters, string $headExtra = '', string $extraClass = ''): void
{
    $fld = $section['fldname'];
    $label = ds_format_label($section['label']);
    $checks = vd_is_check_section($section);
    $classes = 'ds-section vd-sec' . (vd_is_full($section) ? ' vd-sec--full' : '') . ($checks ? ' vd-sec--checks' : '')
             . ($section['kind'] === 'shape' ? ' vd-sec--shape' : '') . ($extraClass !== '' ? ' ' . $extraClass : '');
    ?>
    <div class="<?= e($classes) ?>" id="vd-<?= e(preg_replace('/[^A-Za-z0-9_-]/', '', $fld)) ?>" data-title="<?= e($label) ?>" data-fldname="<?= e($fld) ?>"<?= !empty($section['range']) ? ' data-range="1"' : '' ?>>
        <div class="ds-section-head vd-head">
            <h2 class="vd-label"><?= e($label) ?></h2>
            <?= $headExtra ?>
            <?php if ($fld === 'Weight'): ?>
                <span class="vd-fromto">
                    <input type="number" step="0.01" min="0" placeholder="From" class="ds-range-input" aria-label="<?= e($label) ?> from" name="f[Weight_from]" value="<?= e((string)($priorFilters['Weight_from'] ?? '')) ?>">
                    <input type="number" step="0.01" min="0" placeholder="To" class="ds-range-input" aria-label="<?= e($label) ?> to" name="f[Weight_to]" value="<?= e((string)($priorFilters['Weight_to'] ?? '')) ?>">
                </span>
                <button type="button" class="ds-section-reset-btn" data-reset-section="Weight">Reset</button>
            <?php endif; ?>
        </div>

        <?php if ($section['kind'] === 'checkbox'): ?>
            <div class="vd-pills vd-pills--checks">
                <label class="ds-pill<?= !empty($priorFilters[$fld]) ? ' ds-selected' : '' ?>">
                    <input type="checkbox" name="f[<?= e($fld) ?>]" value="1" class="ds-visually-hidden-input" <?= !empty($priorFilters[$fld]) ? 'checked' : '' ?>>
                    <?= e($label) ?>
                </label>
            </div>

        <?php elseif ($section['kind'] === 'range' || $section['kind'] === 'generic_range'): ?>
            <?php $step = preg_match('/price|amount|amt|rap/i', $fld) ? '1' : '0.01'; ?>
            <div class="vd-range">
                <?= vd_stepper("f[{$fld}_from]", (string)($priorFilters[$fld . '_from'] ?? ''), 'From', $label . ' from', $step) ?>
                <?= vd_stepper("f[{$fld}_to]", (string)($priorFilters[$fld . '_to'] ?? ''), 'To', $label . ' to', $step) ?>
            </div>

        <?php elseif ($section['kind'] === 'generic_text'): ?>
            <div class="vd-range">
                <input type="text" class="ds-range-input ds-text-input vd-text" aria-label="<?= e($label) ?>" placeholder="Contains…" name="f[<?= e($fld) ?>_text]" value="<?= e((string)($priorFilters[$fld . '_text'] ?? '')) ?>">
            </div>

        <?php elseif ($section['options'] === []): ?>
            <p class="vd-empty">No options configured yet.</p>

        <?php elseif ($section['kind'] === 'shape'): ?>
            <div class="vd-shapes">
                <?php foreach ($section['options'] as $opt):
                    $checkedAttr = ds_option_was_checked($section, $opt, $priorFilters, $hasPriorFilters) ? 'checked' : '';
                    $isAllOpt = strcasecmp($opt['label'], 'all') === 0;
                ?>
                    <label class="ds-shape-btn vd-shape<?= $checkedAttr ? ' ds-selected' : '' ?><?= $isAllOpt ? ' vd-shape--all' : '' ?>">
                        <input type="checkbox" name="f[<?= e($fld) ?>][]" value="<?= e(ds_option_submit_value($section, $opt)) ?>" class="ds-visually-hidden-input" <?= $checkedAttr ?>>
                        <span class="vd-shape-icon">
                            <?php if ($isAllOpt): ?>
                                <span class="vd-shape-all">ALL</span>
                            <?php elseif (!empty($opt['image'])): ?>
                                <span class="vd-shape-img" style="--vd-src:url('<?= e(str_replace(["'", '\\', ')'], ['%27', '', '%29'], (string)$opt['image'])) ?>')"></span>
                            <?php else: ?>
                                <span class="vd-shape-all">◇</span>
                            <?php endif; ?>
                        </span>
                        <span class="vd-shape-label"><?= e($isAllOpt ? 'All' : $opt['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

        <?php else: /* pill and checkbox_grid */ ?>
            <div class="vd-pills<?= $checks ? ' vd-pills--checks' : '' ?>">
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
            <?= ds_section_extras($section, $priorFilters) /* e.g. Nat Fancy Color "Exact" */ ?>
        <?php endif; ?>
    </div>
    <?php
}

/** 3 EX / 3 VG / 3EX-VG tick boxes, shown at the right of the Cut heading (f[CPS3][]). */
function vd_render_presets(array $priorFilters): void
{
    $priorPreset = (array)($priorFilters['CPS3'] ?? []);
    ?>
    <div class="ds-section vd-presets" id="vd-CPS3" data-title="Cut · Polish · Symmetry" data-fldname="CPS3" data-no-reset>
        <div class="vd-pills vd-pills--checks" role="group" aria-label="Cut, Polish and Symmetry shortcuts">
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
    <?php
}

/** All filters of one list in the two-column grid. */
function vd_render_list(array $list, array $priorFilters, bool $hasPriorFilters, array $pageFldnames): void
{
    $withPresets = in_array('CutGrade', $pageFldnames, true) && in_array('Polish', $pageFldnames, true) && in_array('Symmetry', $pageFldnames, true);
    // Fancy colours sit right under Color, switched with Colorless / Fancy.
    $fancy = array_values(array_filter($list, fn($s) => in_array($s['fldname'], ['NatFancyColor', 'NatFancyColorIntensity'], true)));
    $hasColor = in_array('Color', array_column($list, 'fldname'), true);
    if ($hasColor && $fancy !== []) {
        $list = array_values(array_filter($list, fn($s) => !in_array($s['fldname'], ['NatFancyColor', 'NatFancyColorIntensity'], true)));
    }
    $fancyChosen = false;
    foreach ($fancy as $s) {
        foreach ((array)($priorFilters[$s['fldname']] ?? []) as $v) {
            if ($v !== '' && $v !== '__ALL__') {
                $fancyChosen = true;
            }
        }
    }

    echo '<div class="vd-grid">';
    foreach ($list as $section) {
        $fld = $section['fldname'];
        if ($fld === 'Color' && $fancy !== []) {
            $toggle = '<span class="vd-toggle" role="group" aria-label="Colour type">'
                . '<button type="button" data-vd-colour="white" aria-pressed="' . ($fancyChosen ? 'false' : 'true') . '">Colorless</button>'
                . '<button type="button" data-vd-colour="fancy" aria-pressed="' . ($fancyChosen ? 'true' : 'false') . '">Fancy</button>'
                . '</span>';
            // Fancy: the Color heading (with the switch) stays, its pills fold away
            vd_render_section($section, $priorFilters, $hasPriorFilters, $toggle, 'vd-white-only' . ($fancyChosen ? ' vd-collapsed' : ''));
            foreach ($fancy as $f) {
                vd_render_section($f, $priorFilters, $hasPriorFilters, '', 'vd-fancy-only' . ($fancyChosen ? '' : ' vd-off'));
            }
            continue;
        }
        if ($fld === 'CutGrade' && $withPresets) {
            echo '<div class="vd-cell">';
            vd_render_section($section, $priorFilters, $hasPriorFilters);
            vd_render_presets($priorFilters);
            echo '</div>';
            continue;
        }
        vd_render_section($section, $priorFilters, $hasPriorFilters);
    }
    echo '</div>';
}

$pageTitle = 'Diamond Search';
$pageSubtitle = '';
$activeNav = 'diamond_search';
$bodyClass = 'vd vd-cond vd-search compact-footer no-footer-gap';
$wideContent = true;
$hideFooterBar = true;

$pageFldnames = array_merge(array_column($sections, 'fldname'), array_column($advancedSections, 'fldname'));
$searchIcon = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M15.5 15.5 21 21" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
$resetIcon = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M20 12a8 8 0 1 1-2.34-5.66M20 4v5h-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

require_once __DIR__ . '/../../../includes/header.php';
?>
    <section class="ds-page vd-page">
        <form method="post" action="<?= e(asset_url('/modules/user/results.php')) ?>" id="dsForm" class="vd-form">
            <div class="vd-topbar">
                <h1 class="vd-title">Diamond Search</h1>
                <label class="vd-stone">
                    <span class="rs-sr-only">Search by Stone ID / Cert No</span>
                    <input type="text" name="f[stone_q]" value="<?= e((string)($priorFilters['stone_q'] ?? '')) ?>" placeholder="Search by Stone ID / Cert No" autocomplete="off">
                </label>
                <span class="vd-topbar-hint">Multiple stone IDs: separate with commas</span>
                <span class="vd-topbar-btns">
                    <button type="submit" class="vd-btn vd-btn--solid">Search <?= $searchIcon ?></button>
                    <button type="button" class="vd-btn vd-btn--line" id="dsResetBtn">Reset <?= $resetIcon ?></button>
                </span>
            </div>

            <?php if ($sections === [] && $advancedSections === []): ?>
                <p class="vd-empty">No filters are currently active. An administrator can enable filter fields from the Diamond Search Fields table, and add options to the relevant lookup tables (Shape, Color, Clarity, Cut, Polish, Symmetry, Fluorescence, Lab).</p>
            <?php endif; ?>

            <?php vd_render_list($sections, $priorFilters, $hasPriorFilters, $pageFldnames); ?>

            <?php if ($advancedSections !== []): ?>
                <div class="vd-more">
                    <button type="button" class="vd-more-btn" id="dsAdvancedToggleBtn" aria-expanded="<?= $advancedStartsOpen ? 'true' : 'false' ?>" aria-controls="dsAdvancedPanel">
                        <span class="vd-more-icon" aria-hidden="true">+</span>
                        <span>More filters</span>
                    </button>
                </div>
                <div class="vd-advanced" id="dsAdvancedPanel" <?= $advancedStartsOpen ? '' : 'hidden' ?>>
                    <?php vd_render_list($advancedSections, $priorFilters, $hasPriorFilters, $pageFldnames); ?>
                </div>
            <?php endif; ?>

            <div class="vd-bottom">
                <button type="submit" class="vd-btn vd-btn--solid">Search <?= $searchIcon ?></button>
            </div>
        </form>
    </section>

    <script src="<?= e(asset_url_versioned('/assets/js/diamond_search.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_verdant.js')) ?>"></script>
    <script src="<?= e(asset_url_versioned('/assets/js/search_verdant_cond.js')) ?>"></script>
<?php
require_once __DIR__ . '/../../../includes/footer.php';
