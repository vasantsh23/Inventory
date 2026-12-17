<?php
/**
 * templates/search/_parts/ishtara_bits.php — pieces shared by the Ishtara
 * Results and View Cart pages: solid icons for the navy buttons and the
 * "Total Pages:N  Records Per Page:[100]  1 2 3" footer.
 */
if (!function_exists('search_template_view')) { http_response_code(404); exit; } // only via modules/user/*.php
if (function_exists('ish_icon')) {
    return;
}

/** Small solid icons (fill = currentColor). */
function ish_icon(string $name): string
{
    $p = [
        'report' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm-.5 1.6L18.4 8.5H13.5zM8.3 12h1.9l1.3 2.1 1.3-2.1h1.9l-2.2 3.3 2.3 3.4h-1.9l-1.4-2.2-1.4 2.2H8.2l2.3-3.4z"/>',
        'stock'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zm-.5 1.6L18.4 8.5H13.5zM11 11h2v4.2l1.6-1.6 1.4 1.4-4 4-4-4 1.4-1.4 1.6 1.6z"/>',
        'filter' => '<path d="M4 4h2v9H4zm0 12h2v4H4zM3 13.5h4v2H3zM11 4h2v3h-2zm0 6h2v10h-2zM10 7.5h4v2h-4zM18 4h2v10h-2zm0 13h2v3h-2zm-1-3h4v2h-4z"/>',
        'eye'    => '<path d="M12 5C6.5 5 2.7 9.4 1.5 12c1.2 2.6 5 7 10.5 7s9.3-4.4 10.5-7C21.3 9.4 17.5 5 12 5zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z"/>',
        'cart'   => '<path d="M2 3h3.2l.7 2H21l-2.4 8.4a2 2 0 0 1-1.9 1.4H9.1l.5 1.7H19v2H8.1L4.3 5H2zm6 17.5a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0zm8 0a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0z"/>',
        'copy'   => '<path d="M8 2h9l5 5v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM3 7h2v13h11v2H5a2 2 0 0 1-2-2z"/>',
        'mail'   => '<path d="M3 5h18a1 1 0 0 1 1 1v.4l-10 6.3L2 6.4V6a1 1 0 0 1 1-1zm-1 3.7 10 6.2 10-6.2V18a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>',
        'memo'   => '<path d="M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm2 5v2h8V7zm0 4v2h8v-2zm0 4v2h5v-2z"/>',
        'user'   => '<path d="M10 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9zm-8 9c0-4 3.6-7 8-7s8 3 8 7zm16-12h2v3h3v2h-3v3h-2v-3h-3v-2h3z"/>',
        'back'   => '<path d="M15.4 4.6 8 12l7.4 7.4-1.4 1.4L5.2 12 14 3.2z"/>',
        'trash'  => '<path d="M9 3h6l1 2h4v2H4V5h4zM6 9h12l-1 12H7z"/>',
        'percent'=> '<path d="M18.4 4.2 20 5.6 5.6 20 4 18.4zM7 4a3 3 0 1 1 0 6 3 3 0 0 1 0-6zm10 10a3 3 0 1 1 0 6 3 3 0 0 1 0-6z"/>',
    ][$name] ?? '';
    return '<svg class="ish-ico" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false">' . $p . '</svg>';
}

/** Navy button with an icon and a (possibly two-line) label. */
function ish_button(string $id, string $icon, string $label, string $extra = ''): string
{
    return '<button type="button" class="ish-tool" id="' . e($id) . '"' . $extra . '><span class="ish-tool-in">' . ish_icon($icon) . ' ' . $label . '</span></button>';
}

/** "Total Pages:3   Records Per Page: [100]   1 2 3" */
function ish_pager(int $page, int $totalPages, int $perPage, string $formAction): void
{
    ?>
    <div class="ish-pager">
        <span>Total Pages:<?= max(1, $totalPages) ?></span>
        <form class="rows-per-page ish-perpage" method="get" action="<?= e($formAction) ?>">
            <label for="perPageSelect">Records Per Page:</label>
            <select id="perPageSelect" name="per_page">
                <?php foreach (rows_per_page_choices() as $opt): ?>
                    <option value="<?= (int)$opt ?>" <?= $perPage === $opt ? 'selected' : '' ?>><?= (int)$opt ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="page" value="1">
        </form>
        <?php if ($totalPages > 1): ?>
            <nav class="ish-pages" aria-label="Pages">
                <?php
                // every page when there are few; otherwise first, last and 3 either side of this one
                $show = [];
                for ($p = 1; $p <= $totalPages; $p++) {
                    if ($totalPages <= 15 || $p === 1 || $p === $totalPages || abs($p - $page) <= 3) {
                        $show[] = $p;
                    }
                }
                $prev = 0;
                foreach ($show as $p) {
                    if ($prev && $p > $prev + 1) {
                        echo '<span class="ish-gap">…</span>';
                    }
                    echo $p === $page
                        ? '<span class="ish-page is-current" aria-current="page">' . $p . '</span>'
                        : '<a class="ish-page" href="?page=' . $p . '">' . $p . '</a>';
                    $prev = $p;
                }
                ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
}
