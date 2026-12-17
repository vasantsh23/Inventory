<?php
/**
 * includes/search_templates.php
 * Templates for the Diamond Search, Results and View Cart / View
 * (Selected) pages — Admin → Search Templates.
 *
 * A template = a LAYOUT (the page markup, a folder under
 * templates/search/<layout>/ holding diamond_search.php, results.php
 * and view_results.php) + its own SETTINGS (colours and font, saved as
 * JSON in search_templates.settings).
 *
 * Built-in layouts:
 *   solitaire — the current design (dark label bars, blue pills,
 *               bordered blue-header results table)
 *   prism     — colourful modern design (gradient hero, filter cards,
 *               shape tiles, gradient table header); its own stylesheet
 *               assets/css/search_prism.css
 *   luxe      — elegant ivory/black/gold, serif headings, sticky
 *               "Your selection" panel (assets/css/search_luxe.css)
 *   spectrum  — bold multi-colour cards, dark sidebar with jump links,
 *               Table / Grid results (assets/css/search_spectrum.css)
 *   verdant   — white page, deep-teal buttons and selections, tan
 *               serif title (Marcellus), Lato text, round shape icons,
 *               two filters per row, "Your Selection" boxes, List / Grid
 *               results (assets/css/search_verdant.css)
 *   verdant_cond — Verdant with a condensed Diamond Search that fits the
 *               window without scrolling (assets/css/search_verdant_cond.css)
 *   ishtara   — white page, one bordered card, navy label bars, grey-blue
 *               option buttons outlined in navy, navy-header Results
 *               table with light-blue alternate rows, Arial
 *               (assets/css/search_ishtara.css)
 *   classic   — the design the pages had before that redesign
 *
 * New templates are made from an existing one (same layout, own name
 * and colours); exactly one template is live. An admin can preview any
 * template for themselves only (?tpl_preview=<key>, ended with
 * ?tpl_preview=off) before making it live.
 *
 * The pages in modules/user/ do all the data work (filters, queries,
 * exports, cart/memo actions) and then include the live template's
 * view file, so every template gets the same features.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const SEARCH_TEMPLATE_DIR = __DIR__ . '/../templates/search';
const SEARCH_TEMPLATE_FALLBACK = 'solitaire';

/** Layouts that exist in code, with the colour settings each one uses
 *  (key => [label, CSS default]). */
function search_template_layouts(): array
{
    return [
        'solitaire' => [
            'name' => 'Solitaire Station',
            'settings' => [
                'accent'       => ['Buttons, selected options and Submit', '#2468d8'],
                'label_bg'     => ['Filter label bars and dark buttons', '#3c4150'],
                'table_head'   => ['Results table header row', '#1f6fd1'],
                'row_band'     => ['Results alternate row shading', '#ebebeb'],
                'border'       => ['Results table cell borders', '#a7abb1'],
                'footer_band'  => ['Blue footer band', '#1f6fd1'],
                'font'         => ['Font', 'Arial, Helvetica, sans-serif'],
            ],
        ],
        'prism' => [
            'name' => 'Prism',
            // Colourful, modern layout: gradient hero, filter cards, shape
            // tiles, gradient results table. The three gradient colours
            // drive every accent; page/card/text colours make light or
            // dark variants (built-ins: Prism, Lagoon, Midnight).
            'settings' => [
                'grad_from' => ['Gradient colour 1 (main accent)', '#7c3aed'],
                'grad_via'  => ['Gradient colour 2', '#db2777'],
                'grad_to'   => ['Gradient colour 3', '#f59e0b'],
                'page_bg'   => ['Page background', '#f5f3ff'],
                'card_bg'   => ['Cards and table background', '#ffffff'],
                'text'      => ['Text colour', '#1e1b4b'],
                'muted'     => ['Secondary text colour', '#6b6890'],
                'font'      => ['Font', "'Poppins', 'Segoe UI', Arial, sans-serif"],
            ],
        ],
        'luxe' => [
            'name' => 'Atelier Luxe',
            // Elegant jewellery-house look: ivory page, black and gold,
            // serif headings, editorial filter rows with a sticky "Your
            // selection" panel; black-and-gold Results table.
            'settings' => [
                'accent'       => ['Accent (gold)', '#b08d57'],
                'ink'          => ['Ink (headings, selected options, table header)', '#1a1a1a'],
                'page_bg'      => ['Page background', '#faf7f2'],
                'card_bg'      => ['Panels and table background', '#ffffff'],
                'muted'        => ['Secondary text colour', '#7a7064'],
                'heading_font' => ['Heading font', "'Playfair Display', Georgia, serif"],
                'font'         => ['Text font', "'Mulish', 'Segoe UI', Arial, sans-serif"],
            ],
        ],
        'spectrum' => [
            'name' => 'Spectrum',
            // Bold and playful: dark sidebar with jump links, every filter
            // card in its own colour, round shape chips; Results with
            // colourful summary and a Table / Grid view switch.
            'settings' => [
                'c1'         => ['Colour 1', '#ff5a5f'],
                'c2'         => ['Colour 2', '#ffb400'],
                'c3'         => ['Colour 3', '#00a699'],
                'c4'         => ['Colour 4', '#7b61ff'],
                'c5'         => ['Colour 5', '#2d9cdb'],
                'sidebar_bg' => ['Sidebar and table header', '#16161d'],
                'page_bg'    => ['Page background', '#fff8f1'],
                'card_bg'    => ['Cards background', '#ffffff'],
                'text'       => ['Text colour', '#16161d'],
                'font'       => ['Font', "'Jost', 'Segoe UI', Arial, sans-serif"],
            ],
        ],
        'verdant' => [
            'name' => 'Verdant',
            // Clean white page, deep-teal buttons / selected options /
            // summary boxes, tan serif page titles, round shape icons,
            // two filters per row; Results with "Your Selection" boxes,
            // List / Grid view and icon tools.
            'settings' => [
                'primary'      => ['Main colour (buttons, selected options, boxes)', '#054442'],
                'title'        => ['Page title colour', '#c09c7b'],
                'icon'         => ['Shape icon colour', '#c09c7b'],
                'text'         => ['Text colour', '#000000'],
                'muted'        => ['Unselected option text', '#999999'],
                'page_bg'      => ['Page background', '#ffffff'],
                'band'         => ['Table alternate row / header', '#f1f1f1'],
                'heading_font' => ['Title font', "'Marcellus', Georgia, serif"],
                'font'         => ['Text font', "'Lato', 'Segoe UI', Arial, sans-serif"],
            ],
        ],
        'verdant_cond' => [
            'name' => 'Verdant-cond',
            // Verdant, condensed: same look and the same Results / View
            // Cart pages, but a tighter Diamond Search that is shrunk to fit
            // the window, so the whole form and Search show without scrolling.
            'settings' => [
                'primary'      => ['Main colour (buttons, selected options, boxes)', '#054442'],
                'title'        => ['Page title colour', '#c09c7b'],
                'icon'         => ['Shape icon colour', '#c09c7b'],
                'text'         => ['Text colour', '#000000'],
                'muted'        => ['Unselected option text', '#999999'],
                'page_bg'      => ['Page background', '#ffffff'],
                'band'         => ['Table alternate row / header', '#f1f1f1'],
                'heading_font' => ['Title font', "'Marcellus', Georgia, serif"],
                'font'         => ['Text font', "'Lato', 'Segoe UI', Arial, sans-serif"],
            ],
        ],
        'ishtara' => [
            'name' => 'Ishtara',
            // White page, one bordered card, navy label bars beside each
            // filter, grey-blue option buttons outlined in navy (navy when
            // chosen), square shape tiles; Results with navy two-line
            // buttons and a navy-header table with light-blue rows.
            'settings' => [
                'navy'  => ['Main colour (label bars, chosen options, table header)', '#213c7f'],
                'btn'   => ['Results buttons', '#2c4a8a'],
                'pill'  => ['Option buttons background', '#d7dce8'],
                'band'  => ['Table alternate rows', '#c5d3f7'],
                'link'  => ['Stock no. and certificate links', '#2aa6dc'],
                'text'  => ['Text colour', '#212529'],
                'grid'  => ['Table lines', '#4a4a4a'],
                'line'  => ['Card border and separators', '#e5e5e5'],
                'page_bg' => ['Page background', '#ffffff'],
                'font'  => ['Font', 'Arial, Helvetica, sans-serif'],
            ],
        ],
        'classic' => [
            'name' => 'Classic',
            // Classic takes its colours and fonts from Admin → Theme Settings.
            'settings' => [],
        ],
    ];
}

function search_templates_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        try {
            get_db()->query('SELECT 1 FROM search_templates LIMIT 1');
            $ready = true;
        } catch (Throwable $e) {
            $ready = false;
        }
    }
    return $ready;
}

/** All templates, live one first, then by sort order. */
function search_templates_all(): array
{
    if (!search_templates_ready()) {
        return [];
    }
    $rows = get_db()->query('SELECT * FROM search_templates ORDER BY is_active DESC, sort_order, id')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[$r['template_key']] = search_template_normalise($r);
    }
    return $out;
}

function search_template_get(string $key): ?array
{
    if (!search_templates_ready()) {
        return null;
    }
    $st = get_db()->prepare('SELECT * FROM search_templates WHERE template_key = :k');
    $st->execute([':k' => $key]);
    $row = $st->fetch();
    return $row ? search_template_normalise($row) : null;
}

function search_template_normalise(array $r): array
{
    $layouts = search_template_layouts();
    $layout = isset($layouts[$r['layout']]) ? $r['layout'] : SEARCH_TEMPLATE_FALLBACK;
    $saved = json_decode((string)($r['settings'] ?? ''), true);
    $settings = [];
    foreach ($layouts[$layout]['settings'] as $k => [$label, $default]) {
        $settings[$k] = is_array($saved) && isset($saved[$k]) && is_string($saved[$k]) && $saved[$k] !== '' ? $saved[$k] : $default;
    }
    return [
        'key' => (string)$r['template_key'],
        'name' => (string)$r['name'],
        'description' => (string)($r['description'] ?? ''),
        'layout' => $layout,
        'is_builtin' => (int)$r['is_builtin'] === 1,
        'is_active' => (int)$r['is_active'] === 1,
        'settings' => $settings,
    ];
}

/** The template this request should use: an admin's preview, else the live one. */
function search_template_current(): array
{
    static $current = null;
    if ($current !== null) {
        return $current;
    }
    $fallback = [
        'key' => SEARCH_TEMPLATE_FALLBACK, 'name' => 'Solitaire Station', 'description' => '',
        'layout' => SEARCH_TEMPLATE_FALLBACK, 'is_builtin' => true, 'is_active' => true,
        'settings' => array_map(fn($s) => $s[1], search_template_layouts()[SEARCH_TEMPLATE_FALLBACK]['settings']),
    ];
    if (!search_templates_ready()) {
        return $current = $fallback;
    }

    // Admin-only preview, remembered for the session.
    $user = function_exists('current_user') ? current_user() : null;
    $isAdmin = $user !== null && in_array('admin', modules_for_level((int)($user['level'] ?? 0)), true);

    // Admin → Search Templates shows each template's pages live in a small
    // frame: ?tpl_view=<key> applies that template to this one request only
    // (nothing remembered, no preview bar) and lets this site frame it.
    if ($isAdmin && isset($_GET['tpl_view'])) {
        $t = search_template_get((string)$_GET['tpl_view']);
        if ($t !== null) {
            if (!headers_sent()) {
                header('X-Frame-Options: SAMEORIGIN');
            }
            $t['previewing'] = false;
            return $current = $t;
        }
    }
    if ($isAdmin && isset($_GET['tpl_preview'])) {
        $want = (string)$_GET['tpl_preview'];
        if ($want === 'off') {
            unset($_SESSION['search_tpl_preview']);
        } elseif (search_template_get($want) !== null) {
            $_SESSION['search_tpl_preview'] = $want;
        }
    }
    if ($isAdmin && !empty($_SESSION['search_tpl_preview'])) {
        $t = search_template_get((string)$_SESSION['search_tpl_preview']);
        if ($t !== null) {
            $t['previewing'] = !$t['is_active'];
            return $current = $t;
        }
    }

    $row = get_db()->query('SELECT * FROM search_templates WHERE is_active = 1 ORDER BY id LIMIT 1')->fetch();
    return $current = ($row ? search_template_normalise($row) : $fallback);
}

/** Path of the view file for $page ('diamond_search', 'results', 'view_results'). */
function search_template_view(string $page): string
{
    $layout = search_template_current()['layout'];
    $file = SEARCH_TEMPLATE_DIR . '/' . $layout . '/' . $page . '.php';
    if (!is_file($file)) {
        $file = SEARCH_TEMPLATE_DIR . '/' . SEARCH_TEMPLATE_FALLBACK . '/' . $page . '.php';
    }
    return $file;
}

function search_template_hex(string $v, string $default): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtolower($v) : $default;
}

/** Same colour, $pct darker — for hover states. */
function search_template_darken(string $hex, float $pct = 0.14): string
{
    $hex = ltrim($hex, '#');
    $rgb = array_map(fn($i) => (int)round(hexdec(substr($hex, $i, 2)) * (1 - $pct)), [0, 2, 4]);
    return sprintf('#%02x%02x%02x', ...$rgb);
}

/** A font setting cleaned for CSS (letters, digits, spaces, commas, quotes, hyphens). */
function search_template_font(string $value, string $default): string
{
    return preg_replace('/[^A-Za-z0-9 ,\'"\-]/', '', $value) ?: $default;
}

/** Google Fonts <link> for the first family of each font stack (system fonts skipped). */
function search_template_font_link(array $stacks): string
{
    $system = ['georgia', 'arial', 'helvetica', 'system-ui', 'serif', 'sans-serif', 'segoe ui', 'times new roman', 'verdana', 'tahoma'];
    $families = [];
    foreach ($stacks as $stack) {
        $first = trim(explode(',', (string)$stack)[0], " '\"");
        if ($first === '' || in_array(strtolower($first), $system, true) || !preg_match('/^[A-Za-z0-9 ]+$/', $first)) {
            continue;
        }
        $weights = [
            'marcellus' => '', 'cinzel' => ':wght@400;500;600;700', 'lato' => ':wght@300;400;700',
            'abril fatface' => '', 'dm serif display' => '', 'yeseva one' => '',
        ][strtolower($first)] ?? ':wght@400;500;600;700';
        $families[$first] = 'family=' . str_replace(' ', '+', $first) . $weights;
    }
    if ($families === []) {
        return '';
    }
    return '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . e(implode('&', $families)) . '&amp;display=swap">';
}

/** true when a colour is dark (so light text and inverted shape icons are needed). */
function search_template_is_dark(string $hex): bool
{
    $hex = ltrim($hex, '#');
    [$r, $g, $b] = array_map(fn($i) => hexdec(substr($hex, $i, 2)), [0, 2, 4]);
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 128;
}

/** $hex mixed into $base: $amount 0 = $base, 1 = $hex (for soft tints and lines). */
function search_template_mix(string $hex, string $base, float $amount): string
{
    $a = ltrim($hex, '#');
    $b = ltrim($base, '#');
    $out = '#';
    foreach ([0, 2, 4] as $i) {
        $out .= sprintf('%02x', (int)round(hexdec(substr($a, $i, 2)) * $amount + hexdec(substr($b, $i, 2)) * (1 - $amount)));
    }
    return $out;
}

/** <style> applying the template's settings (printed in <head> by
 *  includes/header.php), plus the admin preview notice styling. */
function search_template_head_html(): string
{
    $t = search_template_current();
    $css = '';
    if ($t['layout'] === 'solitaire') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()['solitaire']['settings']);
        $s = $t['settings'];
        $accent = search_template_hex($s['accent'], $d['accent']);
        $label = search_template_hex($s['label_bg'], $d['label_bg']);
        $head = search_template_hex($s['table_head'], $d['table_head']);
        $band = search_template_hex($s['row_band'], $d['row_band']);
        $border = search_template_hex($s['border'], $d['border']);
        $foot = search_template_hex($s['footer_band'], $d['footer_band']);
        $font = preg_replace('/[^A-Za-z0-9 ,\'"\-]/', '', $s['font']) ?: $d['font'];
        $css = "body.ds-v2{--dsv-blue:$accent;--dsv-blue-hover:" . search_template_darken($accent) . ";--dsv-slate:$label;--dsv-slate-hover:" . search_template_darken($label) . ";--dsv-band:$foot;font-family:$font}"
             . "body.rs-v2{--rs-blue:$accent;--rs-blue-hover:" . search_template_darken($accent) . ";--rs-head:$head;--rs-band:$band;--rs-border:$border;--rs-footband:$foot;--checkbox-checked:$accent;--results-table-font:$font;font-family:$font}";
    }
    $link = '';
    if ($t['layout'] === 'prism') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()['prism']['settings']);
        $s = $t['settings'];
        $c = [];
        foreach (['grad_from', 'grad_via', 'grad_to', 'page_bg', 'card_bg', 'text', 'muted'] as $k) {
            $c[$k] = search_template_hex($s[$k], $d[$k]);
        }
        $font = search_template_font($s['font'], $d['font']);
        $dark = search_template_is_dark($c['card_bg']);
        $css = 'body.pz{'
             . "--pz-1:{$c['grad_from']};--pz-2:{$c['grad_via']};--pz-3:{$c['grad_to']};"
             . '--pz-1-hover:' . search_template_darken($c['grad_from']) . ';'
             . "--pz-page:{$c['page_bg']};--pz-card:{$c['card_bg']};--pz-text:{$c['text']};--pz-muted:{$c['muted']};"
             . '--pz-tint:' . search_template_mix($c['grad_from'], $c['card_bg'], $dark ? 0.22 : 0.10) . ';'
             . '--pz-tint-2:' . search_template_mix($c['grad_via'], $c['card_bg'], $dark ? 0.18 : 0.08) . ';'
             . '--pz-line:' . search_template_mix($c['text'], $c['card_bg'], $dark ? 0.22 : 0.12) . ';'
             . '--pz-band:' . search_template_mix($c['grad_from'], $c['card_bg'], $dark ? 0.10 : 0.045) . ';'
             . '--pz-icon-filter:' . ($dark ? 'invert(1) brightness(1.6)' : 'none') . ';'
             . '--checkbox-checked:' . $c['grad_from'] . ';--checkbox-border:' . search_template_mix($c['text'], $c['card_bg'], 0.35) . ';--checkbox-bg:' . $c['card_bg'] . ';'
             . "font-family:$font}";
        $link = search_template_font_link([$font]) . '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_prism.css')) . '">';
    } elseif ($t['layout'] === 'luxe') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()['luxe']['settings']);
        $s = $t['settings'];
        $c = [];
        foreach (['accent', 'ink', 'page_bg', 'card_bg', 'muted'] as $k) {
            $c[$k] = search_template_hex($s[$k], $d[$k]);
        }
        $font = search_template_font($s['font'], $d['font']);
        $head = search_template_font($s['heading_font'], $d['heading_font']);
        $dark = search_template_is_dark($c['card_bg']);
        $css = 'body.lx{'
             . "--lx-gold:{$c['accent']};--lx-ink:{$c['ink']};--lx-page:{$c['page_bg']};--lx-card:{$c['card_bg']};--lx-muted:{$c['muted']};"
             . '--lx-gold-soft:' . search_template_mix($c['accent'], $c['card_bg'], 0.14) . ';'
             . '--lx-line:' . search_template_mix($c['ink'], $c['card_bg'], 0.14) . ';'
             . '--lx-band:' . search_template_mix($c['accent'], $c['card_bg'], 0.06) . ';'
             . '--lx-on-ink:' . (search_template_is_dark($c['ink']) ? '#ffffff' : '#111111') . ';'
             . '--lx-icon-filter:' . ($dark ? 'invert(1) brightness(1.6)' : 'none') . ';'
             . "--lx-head-font:$head;"
             . '--checkbox-checked:' . $c['ink'] . ';--checkbox-border:' . search_template_mix($c['ink'], $c['card_bg'], 0.4) . ';--checkbox-bg:' . $c['card_bg'] . ';'
             . "font-family:$font}";
        $link = search_template_font_link([$font, $head]) . '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_luxe.css')) . '">';
    } elseif ($t['layout'] === 'spectrum') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()['spectrum']['settings']);
        $s = $t['settings'];
        $c = [];
        foreach (['c1', 'c2', 'c3', 'c4', 'c5', 'sidebar_bg', 'page_bg', 'card_bg', 'text'] as $k) {
            $c[$k] = search_template_hex($s[$k], $d[$k]);
        }
        $font = search_template_font($s['font'], $d['font']);
        $dark = search_template_is_dark($c['card_bg']);
        $css = 'body.sp{';
        foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $k) {
            // each colour, a pale tint of it, and the text colour that reads on it
            $css .= "--sp-$k:{$c[$k]};--sp-$k-soft:" . search_template_mix($c[$k], $c['card_bg'], $dark ? 0.22 : 0.12)
                  . ";--sp-$k-on:" . (search_template_is_dark($c[$k]) ? '#ffffff' : '#16161d') . ';';
        }
        $css .= "--sp-side:{$c['sidebar_bg']};--sp-side-text:" . (search_template_is_dark($c['sidebar_bg']) ? '#ffffff' : '#16161d') . ';'
              . "--sp-page:{$c['page_bg']};--sp-card:{$c['card_bg']};--sp-text:{$c['text']};"
              . '--sp-muted:' . search_template_mix($c['text'], $c['card_bg'], 0.62) . ';'
              . '--sp-line:' . search_template_mix($c['text'], $c['card_bg'], 0.12) . ';'
              . '--sp-band:' . search_template_mix($c['text'], $c['card_bg'], 0.035) . ';'
              . '--sp-icon-filter:' . ($dark ? 'invert(1) brightness(1.6)' : 'none') . ';'
              . '--checkbox-checked:' . $c['c4'] . ';--checkbox-border:' . search_template_mix($c['text'], $c['card_bg'], 0.35) . ';--checkbox-bg:' . $c['card_bg'] . ';'
              . "font-family:$font}";
        $link = search_template_font_link([$font]) . '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_spectrum.css')) . '">';
    } elseif ($t['layout'] === 'verdant' || $t['layout'] === 'verdant_cond') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()[$t['layout']]['settings']);
        $s = $t['settings'];
        $c = [];
        foreach (['primary', 'title', 'icon', 'text', 'muted', 'page_bg', 'band'] as $k) {
            $c[$k] = search_template_hex($s[$k] ?? '', $d[$k]);
        }
        $font = search_template_font($s['font'] ?? '', $d['font']);
        $head = search_template_font($s['heading_font'] ?? '', $d['heading_font']);
        $css = 'body.vd{'
             . "--vd-primary:{$c['primary']};--vd-title:{$c['title']};--vd-icon:{$c['icon']};--vd-text:{$c['text']};--vd-muted:{$c['muted']};--vd-page:{$c['page_bg']};--vd-band:{$c['band']};"
             . '--vd-primary-hover:' . search_template_darken($c['primary']) . ';'
             . '--vd-on-primary:' . (search_template_is_dark($c['primary']) ? '#ffffff' : '#111111') . ';'
             . '--vd-line:' . search_template_mix($c['primary'], $c['page_bg'], 0.38) . ';'
             . '--vd-soft:' . search_template_mix($c['primary'], $c['page_bg'], 0.07) . ';'
             . "--vd-head-font:$head;"
             . '--checkbox-checked:' . $c['primary'] . ';--checkbox-border:' . $c['primary'] . ';--checkbox-bg:' . $c['page_bg'] . ';'
             . "font-family:$font}";
        $link = search_template_font_link([$font, $head]) . '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_verdant.css')) . '">';
        if ($t['layout'] === 'verdant_cond') { // condensed Diamond Search on top of Verdant
            $link .= '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_verdant_cond.css')) . '">';
        }
    } elseif ($t['layout'] === 'ishtara') {
        $d = array_map(fn($s) => $s[1], search_template_layouts()['ishtara']['settings']);
        $s = $t['settings'];
        $c = [];
        foreach (['navy', 'btn', 'pill', 'band', 'link', 'text', 'grid', 'line', 'page_bg'] as $k) {
            $c[$k] = search_template_hex($s[$k] ?? '', $d[$k]);
        }
        $font = search_template_font($s['font'] ?? '', $d['font']);
        $css = 'body.ish{'
             . "--ish-navy:{$c['navy']};--ish-btn:{$c['btn']};--ish-pill:{$c['pill']};--ish-band:{$c['band']};--ish-link:{$c['link']};"
             . "--ish-text:{$c['text']};--ish-grid:{$c['grid']};--ish-line:{$c['line']};--ish-page:{$c['page_bg']};"
             . '--ish-navy-dark:' . search_template_darken($c['navy']) . ';'
             . '--checkbox-checked:' . $c['navy'] . ';--checkbox-border:' . $c['grid'] . ';--checkbox-bg:#ffffff;'
             . "font-family:$font}";
        $link = search_template_font_link([$font]) . '<link rel="stylesheet" href="' . e(asset_url_versioned('/assets/css/search_ishtara.css')) . '">';
    }
    $css .= '.tpl-preview-bar{background:#fff3cd;color:#5c4400;border-bottom:1px solid #e6d27a;padding:6px 16px;font:14px Arial,Helvetica,sans-serif;text-align:center}'
          . '.tpl-preview-bar a{color:#5c4400;font-weight:700}';
    return $link . '<style id="search-template-style">' . $css . '</style>';
}

/** Notice shown to an admin previewing a template that is not live. */
function search_template_preview_bar(): string
{
    $t = search_template_current();
    if (empty($t['previewing'])) {
        return '';
    }
    return '<div class="tpl-preview-bar" role="status">Previewing the template <strong>' . e($t['name'])
        . '</strong> — only you see this. <a href="' . e(asset_url('/modules/admin/search_templates.php')) . '">Make it live in Search Templates</a> · '
        . '<a href="?tpl_preview=off">Exit preview</a></div>';
}

// ---- Admin actions -------------------------------------------------

function search_template_activate(string $key): bool
{
    if (search_template_get($key) === null) {
        return false;
    }
    $db = get_db();
    $db->beginTransaction();
    $db->exec('UPDATE search_templates SET is_active = 0');
    $st = $db->prepare('UPDATE search_templates SET is_active = 1 WHERE template_key = :k');
    $st->execute([':k' => $key]);
    $db->commit();
    return true;
}

/** New template copied from $fromKey (its layout and settings). Returns the new key. */
function search_template_create(string $fromKey, string $name, string $description): string
{
    $src = search_template_get($fromKey);
    if ($src === null) {
        throw new InvalidArgumentException('Choose an existing template to start from.');
    }
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('Give the template a name.');
    }
    $base = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $name), '-')) ?: 'template';
    $base = substr($base, 0, 30);
    $key = $base;
    for ($i = 2; search_template_get($key) !== null; $i++) {
        $key = substr($base, 0, 26) . '-' . $i;
    }
    $order = (int)get_db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM search_templates')->fetchColumn();
    $st = get_db()->prepare(
        'INSERT INTO search_templates (template_key, name, description, layout, is_builtin, is_active, settings, sort_order)
         VALUES (:k, :n, :d, :l, 0, 0, :s, :o)'
    );
    $st->execute([
        ':k' => $key, ':n' => mb_substr($name, 0, 80), ':d' => mb_substr(trim($description), 0, 255),
        ':l' => $src['layout'], ':s' => json_encode($src['settings']), ':o' => $order,
    ]);
    return $key;
}

/**
 * Colour settings from the edit form. Each colour has a picker
 * (settings[k]), a hex box (settings_hex[k]) and the value the page
 * loaded with (settings_orig[k]). A hex box that was typed into wins;
 * otherwise the picker's value is used — so picking a colour saves
 * correctly whether or not the page's script ran.
 */
function search_template_posted_settings(array $post): array
{
    $picked = (array)($post['settings'] ?? []);
    $typed = (array)($post['settings_hex'] ?? []);
    $orig = (array)($post['settings_orig'] ?? []);
    $out = [];
    foreach ($picked as $k => $v) {
        $k = (string)$k;
        $v = trim((string)$v);
        $t = trim((string)($typed[$k] ?? ''));
        $o = trim((string)($orig[$k] ?? ''));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $t) && strcasecmp($t, $o) !== 0) {
            $v = $t;
        }
        $out[$k] = $v;
    }
    return $out;
}

/** Save name/description/settings. Built-in templates keep their name and layout but colours can't change. */
function search_template_update(string $key, string $name, string $description, array $settings): void
{
    $t = search_template_get($key);
    if ($t === null) {
        throw new InvalidArgumentException('That template no longer exists.');
    }
    if ($t['is_builtin']) {
        throw new InvalidArgumentException('Built-in templates cannot be changed — create a new template from it instead.');
    }
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('Give the template a name.');
    }
    $clean = [];
    foreach (search_template_layouts()[$t['layout']]['settings'] as $k => [$label, $default]) {
        $v = trim((string)($settings[$k] ?? ''));
        $clean[$k] = str_ends_with($k, 'font') // font, heading_font
            ? (preg_replace('/[^A-Za-z0-9 ,\'"\-]/', '', $v) ?: $default)
            : search_template_hex($v, $default);
    }
    $st = get_db()->prepare('UPDATE search_templates SET name = :n, description = :d, settings = :s WHERE template_key = :k');
    $st->execute([':n' => mb_substr($name, 0, 80), ':d' => mb_substr(trim($description), 0, 255), ':s' => json_encode($clean), ':k' => $key]);
}

function search_template_delete(string $key): void
{
    $t = search_template_get($key);
    if ($t === null) {
        return;
    }
    if ($t['is_builtin']) {
        throw new InvalidArgumentException('Built-in templates cannot be deleted.');
    }
    if ($t['is_active']) {
        throw new InvalidArgumentException('This template is live — make another template live first.');
    }
    $st = get_db()->prepare('DELETE FROM search_templates WHERE template_key = :k AND is_builtin = 0');
    $st->execute([':k' => $key]);
}
