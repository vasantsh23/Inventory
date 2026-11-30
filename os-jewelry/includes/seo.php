<?php
/**
 * SEO head tags for the product page: title, description, canonical, robots,
 * Open Graph (Facebook / WhatsApp / LinkedIn / Pinterest), Twitter Card and
 * schema.org JSON-LD (Organization, WebSite, BreadcrumbList, ProductGroup with all variants).
 */

/** Absolute base URL of this folder, e.g. https://example.com/colorq/  (override with $store['base_url']) */
function site_base_url(array $store): string
{
    if (!empty($store['base_url'])) {
        return rtrim($store['base_url'], '/') . '/';
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir  = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir  = rtrim($dir, '/') . '/';
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function abs_url(string $base, string $path): string
{
    return preg_match('#^https?://#', $path) ? $path : $base . ltrim($path, '/');
}

function product_canonical(string $base, string $style, string $defaultStyle): string
{
    return $style === $defaultStyle ? $base : $base . '?style=' . rawurlencode($style);
}

function render_seo(array $store, array $product, array $variants, array $seoCfg): string
{
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $base      = site_base_url($store);
    $canonical = product_canonical($base, $product['style_no'], $seoCfg['default_style']);
    $title     = $product['seo_title'];
    $desc      = $product['meta_description'];
    $share     = abs_url($base, $product['share_image']);
    $shareAlt  = $product['share_image_alt'];
    $mainImg   = abs_url($base, $product['images'][0]['src']);
    $prices    = array_column($variants, 'price');
    $low       = number_format(min($prices), 2, '.', '');
    $high      = number_format(max($prices), 2, '.', '');
    $inStock   = $product['stock'] > 0;
    $robots    = $store['indexable'] ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, nofollow';

    $o = [];
    $o[] = '<title>' . $h($title) . '</title>';
    $o[] = '<meta name="description" content="' . $h($desc) . '">';
    $o[] = '<meta name="robots" content="' . $robots . '">';
    $o[] = '<link rel="canonical" href="' . $h($canonical) . '">';
    $o[] = '<meta name="author" content="' . $h($store['name']) . '">';
    // Open Graph
    $og = [
        'og:site_name' => $store['name'], 'og:type' => 'product', 'og:locale' => $store['locale'],
        'og:title' => $title, 'og:description' => $desc, 'og:url' => $canonical,
        'og:image' => $share, 'og:image:secure_url' => str_starts_with($share, 'https://') ? $share : null,
        'og:image:type' => 'image/jpeg', 'og:image:width' => '1200', 'og:image:height' => '630', 'og:image:alt' => $shareAlt,
        'product:brand' => $store['name'], 'product:availability' => $inStock ? 'in stock' : 'out of stock',
        'product:condition' => 'new', 'product:price:amount' => $low, 'product:price:currency' => $store['currency'],
        'product:retailer_item_id' => $product['style_no'],
    ];
    foreach ($og as $k => $v) {
        if ($v !== null) { $o[] = '<meta property="' . $k . '" content="' . $h($v) . '">'; }
    }
    // Twitter / X
    foreach ([
        'twitter:card' => 'summary_large_image', 'twitter:title' => $title, 'twitter:description' => $desc,
        'twitter:image' => $share, 'twitter:image:alt' => $shareAlt,
    ] as $k => $v) {
        $o[] = '<meta name="' . $k . '" content="' . $h($v) . '">';
    }

    // ---- JSON-LD ----
    $orgId = $base . '#organization';
    $returnPolicy = [
        '@type' => 'MerchantReturnPolicy',
        'applicableCountry' => $seoCfg['country'],
        'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
        'merchantReturnDays' => $seoCfg['return_days'],
        'returnMethod' => 'https://schema.org/ReturnByMail',
        'returnFees' => 'https://schema.org/FreeReturn',
    ];
    $shipping = [
        '@type' => 'OfferShippingDetails',
        'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => 0, 'currency' => $store['currency']],
        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => $seoCfg['country']],
        'deliveryTime' => [
            '@type' => 'ShippingDeliveryTime',
            'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 2, 'unitCode' => 'DAY'],
            'transitTime'  => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 3, 'unitCode' => 'DAY'],
        ],
    ];
    $images = array_values(array_unique(array_merge(
        [$mainImg, $share],
        array_map(fn($m) => abs_url($base, $m['src']), array_filter($product['images'], fn($m) => $m['type'] === 'image'))
    )));
    $hasVariant = [];
    foreach ($variants as $v) {
        $hasVariant[] = [
            '@type' => 'Product',
            'name' => $product['title'] . ' – ' . $v['title'],
            'sku' => $v['sku'],
            'color' => $v['colour'],
            'material' => $v['karat'] . ' ' . $v['colour'],
            'image' => $mainImg,
            'additionalProperty' => [
                ['@type' => 'PropertyValue', 'name' => 'Gold weight', 'value' => $v['grams'], 'unitCode' => 'GRM'],
                ['@type' => 'PropertyValue', 'name' => 'Gold purity', 'value' => $v['karat']],
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonical . (str_contains($canonical, '?') ? '&' : '?') . 'variant=' . $v['id'],
                'price' => number_format($v['price'], 2, '.', ''),
                'priceCurrency' => $store['currency'],
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => ['@id' => $orgId],
                'shippingDetails' => $shipping,
                'hasMerchantReturnPolicy' => $returnPolicy,
            ],
        ];
    }
    $graph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Organization', '@id' => $orgId, 'name' => $store['name'], 'url' => $base,
                'logo' => ['@type' => 'ImageObject', 'url' => abs_url($base, $store['logo_square']), 'width' => 512, 'height' => 512],
                'image' => abs_url($base, $store['logo']),
            ],
            ['@type' => 'WebSite', '@id' => $base . '#website', 'name' => $store['name'], 'url' => $base, 'publisher' => ['@id' => $orgId]],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $base],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $product['title'], 'item' => $canonical],
                ],
            ],
            [
                '@type' => 'ProductGroup',
                '@id' => $canonical . '#product',
                'name' => $product['title'],
                'description' => trim(preg_replace('/\s+/', ' ', strip_tags($product['description']))),
                'url' => $canonical,
                'productGroupID' => $product['style_no'],
                'sku' => $product['style_no'],
                'brand' => ['@type' => 'Brand', 'name' => $store['name']],
                'category' => 'Apparel & Accessories > Jewelry > Earrings',
                'image' => $images,
                'material' => 'Gold',
                'variesBy' => ['https://schema.org/color', 'https://schema.org/material'],
                'additionalProperty' => [
                    ['@type' => 'PropertyValue', 'name' => 'Diamond shape', 'value' => $product['stone']],
                    ['@type' => 'PropertyValue', 'name' => 'Diamond carat weight', 'value' => $product['carats'], 'unitText' => 'ct'],
                    ['@type' => 'PropertyValue', 'name' => 'Setting', 'value' => $product['setting']],
                    ['@type' => 'PropertyValue', 'name' => 'Closure', 'value' => $product['closure']],
                ],
                'offers' => [
                    '@type' => 'AggregateOffer', 'priceCurrency' => $store['currency'],
                    'lowPrice' => $low, 'highPrice' => $high, 'offerCount' => count($variants),
                    'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                ],
                'hasVariant' => $hasVariant,
            ],
        ],
    ];
    $o[] = '<script type="application/ld+json">' . json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
    return implode("\n", $o) . "\n";
}
