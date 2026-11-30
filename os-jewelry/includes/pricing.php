<?php
/**
 * Price formula (documentation/09-price-calculation-and-app.md, gold weight included):
 *   gold      = grams × gold_price_24k × purity
 *   gold_tot  = gold × (1 + gold_markup%)        or gold + gold_markup €
 *   value     = stone_rate × carats + gold_tot + labour
 *   price     = value × (1 + overall_markup%)    or value + overall_markup €
 *   display   = price × (1 + VAT%) when add_vat is on
 */
function calc_price(float $grams, string $karat, float $carats, array $s): array
{
    $gold = $grams * $s['gold_price_24k'] * $s['purity'][$karat];
    $goldTotal = $s['gold_markup_type'] === 'percent'
        ? $gold * (1 + $s['gold_markup'] / 100)
        : $gold + $s['gold_markup'];
    $diamond = $s['stone_rate_ct'] * $carats;
    $value = $diamond + $goldTotal + $s['labour'];
    $price = $s['overall_markup_type'] === 'percent'
        ? $value * (1 + $s['overall_markup'] / 100)
        : $value + $s['overall_markup'];
    $display = $s['add_vat'] ? $price * (1 + $s['vat_percent'] / 100) : $price;

    return [
        'gold'      => round($gold, 2),
        'gold_total'=> round($goldTotal, 2),
        'diamond'   => round($diamond, 2),
        'value'     => round($value, 2),
        'price'     => round($price, 2),     // formula result
        'display'   => round($display, 2),   // shown to the customer
    ];
}

/** €2.500,00 style (Belgian/European format) */
function money(float $v): string
{
    return '€' . number_format($v, 2, ',', '.');
}

function build_variants(array $product, array $colours, array $karats, array $pricing): array
{
    $variants = [];
    $id = 1;
    foreach ($colours as $colour => $code) {
        foreach ($karats as $k) {
            $p = calc_price($product['gold_weight'][$k], $k, $product['carats'], $pricing);
            $slug = strtolower(str_replace(' ', '-', $colour)) . '-' . strtolower($k);
            $variants[] = [
                'id'      => $id++,
                'title'   => "$colour $k",
                'colour'  => $colour,
                'karat'   => $k,
                'sku'     => $product['style_no'] . '-' . $code . substr($k, 0, 2),
                'grams'   => $product['gold_weight'][$k],
                'price'   => $p['display'],
                'price_formatted' => money($p['display']),
                'breakdown' => $p,
                'swatch'  => "assets/color-variation/$slug.png",
                'tint'    => $code,
            ];
        }
    }
    return $variants;
}
