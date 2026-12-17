<?php
/**
 * templates/search/_parts/verdant_bits.php — pieces shared by the Verdant
 * Results and View Cart pages: line icons, the "Your Selection" boxes and
 * the « ‹ 1 2 3 › » pagination.
 */
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
if (function_exists('vd_icon')) {
    return;
}

/** Thin line icons in the design's style (stroke = currentColor). */
function vd_icon(string $name): string
{
    $p = [
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/>',
        'grid'     => '<rect x="3" y="3" width="7.5" height="7.5" rx="1"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1"/>',
        'calc'     => '<rect x="5" y="2.5" width="14" height="19" rx="2"/><rect x="8" y="5.5" width="8" height="3.5"/><path d="M8.5 12.5h1M11.5 12.5h1M14.5 12.5h1M8.5 15.5h1M11.5 15.5h1M14.5 15.5h1M8.5 18.5h1M11.5 18.5h1M14.5 18.5h1"/>',
        'heart'    => '<path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.9 4 7.4 4c2 0 3.6 1.1 4.6 2.7C13 5.1 14.6 4 16.6 4c3.5 0 5.8 3.6 4.6 7.1-1.7 4.8-9.2 9.4-9.2 9.4z"/>',
        'cartplus' => '<path d="M2.5 3.5h2.6l2.3 11.2h11.2l2.1-8H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/><path d="M13 7.5v5M10.5 10h5"/>',
        'cart'     => '<path d="M2.5 3.5h2.6l2.3 11.2h11.2l2.1-8H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/>',
        'xls'      => '<path d="M14 2.5H6.5a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V8z"/><path d="M14 2.5V8h5.5M9 12.5l5 6M14 12.5l-5 6"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
        'download' => '<path d="M12 3.5v12M7 10.5l5 5 5-5M4 20.5h16"/>',
        'search'   => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/>',
        'back'     => '<path d="M15 5l-7 7 7 7"/>',
        'trash'    => '<path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13"/>',
        'copy'     => '<rect x="8" y="8" width="12.5" height="12.5" rx="2"/><path d="M16 8V5.5a2 2 0 0 0-2-2H5.5a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2H8"/>',
        'percent'  => '<path d="M5 19 19 5"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
    ][$name] ?? '';
    return '<svg class="vd-ico" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

/** "Your Selection": five teal boxes, filled in by search_verdant.js from the ticked rows. */
function vd_selection_boxes(): void
{
    ?>
    <div class="vd-selection" aria-live="polite">
        <h2 class="vd-sel-title">Your Selection</h2>
        <div class="vd-boxes">
            <div class="vd-box"><strong data-vd-sum="pieces">0</strong><span>Total Pieces</span></div>
            <div class="vd-box"><strong data-vd-sum="carats">0.00</strong><span>Total Carats</span></div>
            <div class="vd-box"><strong data-vd-sum="disc">0.00%</strong><span>Avg Disc%</span></div>
            <div class="vd-box"><strong data-vd-sum="ppc">0.00</strong><span>Avg Price/Ct.</span></div>
            <div class="vd-box"><strong data-vd-sum="total">0.00</strong><span>Total Price</span></div>
        </div>
    </div>
    <?php
}

/** « ‹ 1 2 3 4 5 › » — five page numbers around the current one. */
function vd_pagination(int $page, int $totalPages, callable $urlFor): void
{
    if ($totalPages <= 1) {
        return;
    }
    $item = function (string $text, ?int $p, string $aria, bool $current = false) use ($urlFor): string {
        if ($current) {
            return '<span class="vd-pg is-current" aria-current="page">' . $text . '</span>';
        }
        if ($p === null) {
            return '<span class="vd-pg is-disabled" aria-hidden="true">' . $text . '</span>';
        }
        return '<a class="vd-pg" href="' . e($urlFor($p)) . '" aria-label="' . e($aria) . '">' . $text . '</a>';
    };
    $start = max(1, min($page - 2, $totalPages - 4));
    $end = min($totalPages, $start + 4);
    echo '<nav class="vd-pages" aria-label="Pages">';
    echo $item('&laquo;', $page > 1 ? 1 : null, 'First page');
    echo $item('&lsaquo;', $page > 1 ? $page - 1 : null, 'Previous page');
    for ($p = $start; $p <= $end; $p++) {
        echo $item((string)$p, $p, 'Page ' . $p, $p === $page);
    }
    echo $item('&rsaquo;', $page < $totalPages ? $page + 1 : null, 'Next page');
    echo $item('&raquo;', $page < $totalPages ? $totalPages : null, 'Last page');
    echo '</nav>';
}

/** Round icon button; its tooltip is the button's label from Results Buttons. */
function vd_tool_button(string $key, string $id, string $icon, string $extra = '', string $type = 'button'): string
{
    $text = rb_text($key);
    return '<button type="' . e($type) . '" class="vd-icon-btn"' . ($id !== '' ? ' id="' . e($id) . '"' : '')
        . ' title="' . e($text) . '" aria-label="' . e($text) . '">' . vd_icon($icon) . $extra . '</button>';
}

/** Round icon link; tooltip from Results Buttons. */
function vd_tool_link(string $key, string $href, string $icon): string
{
    $text = rb_text($key);
    return '<a class="vd-icon-btn" href="' . e($href) . '" title="' . e($text) . '" aria-label="' . e($text) . '">' . vd_icon($icon) . '</a>';
}

