<?php
/**
 * includes/results_buttons.php
 * Buttons on Results and View Cart / View (Selected) — table
 * `results_buttons` (sql/migration_results_buttons.sql), edited in
 * Admin → Manage Tables → Results Buttons: show / hide, label, order.
 * A design asks rb_on('copy'), rb_label('copy') and prints the buttons
 * in rb_sort() order. Until the table exists every button shows with
 * its default label.
 */
declare(strict_types=1);

/** button_key => [page, default label, default active, default order] */
function results_buttons_defaults(): array
{
    return [
        'detailed_report'  => ['Results', 'Detailed|Report', true, 10],
        'complete_stock'   => ['Results', 'Complete|Stock', true, 20],
        'modify_filter'    => ['Results', 'Modify|Filter', true, 30],
        'view_selected'    => ['Results', 'View|(Selected)', true, 40],
        'inquiry'          => ['Results', 'Inquiry|(Selected)', false, 50],
        'copy'             => ['Results', 'Copy', true, 60],
        'add_to_cart'      => ['Results', 'Add to Cart', true, 70],
        'view_cart'        => ['Results', 'View|Cart', true, 80],
        'memo1'            => ['Results', 'Memo-1', true, 90],
        'memo3'            => ['Results', 'Memo-3', true, 100],
        'add_customer'     => ['Results', 'Add|Customer', true, 110],
        'phone_view_bar'   => ['Results', 'View(Selected)', true, 120],
        'cart_excel'       => ['View Cart', 'Detailed|Report', true, 10],
        'cart_inquiry'     => ['View Cart', 'Inquiry|(Selected)', false, 20],
        'cart_copy'        => ['View Cart', 'Copy', true, 30],
        'cart_markup_copy' => ['View Cart', 'Markup|Copy', true, 40],
        'cart_back'        => ['View Cart', 'Back to|Results', true, 50],
        'cart_modify'      => ['View Cart', 'Modify|Filter', true, 60],
        'cart_view_cart'   => ['View Cart', 'View|Cart', true, 70],
        'cart_clear'       => ['View Cart', 'Clear|Cart', true, 80],
    ];
}

/** button_key => ['label' => string, 'active' => bool, 'order' => int] */
function results_buttons(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $all = [];
    foreach (results_buttons_defaults() as $key => [$page, $label, $active, $order]) {
        $all[$key] = ['label' => $label, 'active' => $active, 'order' => $order];
    }
    try {
        foreach (get_db()->query('SELECT button_key, label, active, orderid FROM results_buttons') as $r) {
            $key = (string)$r['button_key'];
            if (!isset($all[$key])) {
                continue; // unknown key: ignored
            }
            $label = trim((string)$r['label']);
            $all[$key] = [
                'label'  => $label !== '' ? $label : $all[$key]['label'],
                'active' => strcasecmp(trim((string)$r['active']), 'yes') === 0,
                'order'  => (int)$r['orderid'],
            ];
        }
    } catch (Throwable $e) {
        // table not created yet (migration not run) — defaults
    }
    return $all;
}

/** Is this button switched on? */
function rb_on(string $key): bool
{
    return results_buttons()[$key]['active'] ?? false;
}

/** The button's label as HTML: a | becomes a line break ($twoLine) or a space. */
function rb_label(string $key, bool $twoLine = true): string
{
    $parts = array_map('trim', explode('|', results_buttons()[$key]['label'] ?? $key));
    return implode($twoLine ? ' <br>' : ' ', array_map('e', array_filter($parts, fn($p) => $p !== '')));
}

/** Plain-text label (for titles / aria-labels). */
function rb_text(string $key): string
{
    return rb_label($key, false) === '' ? $key : html_entity_decode(strip_tags(rb_label($key, false)), ENT_QUOTES);
}

/**
 * Keeps only the switched-on buttons of [button_key => html] and returns
 * their HTML in the table's order.
 */
function rb_sort(array $buttons): array
{
    $all = results_buttons();
    $buttons = array_filter($buttons, fn($html, $key) => $html !== '' && rb_on($key), ARRAY_FILTER_USE_BOTH);
    uksort($buttons, fn($a, $b) => ($all[$a]['order'] ?? 0) <=> ($all[$b]['order'] ?? 0));
    return array_values($buttons);
}
