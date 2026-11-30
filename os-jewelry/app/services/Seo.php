<?php
/** Structured data (schema.org JSON-LD) for search engines. */
final class Seo
{
    /** <script type="application/ld+json"> for one or more schema objects. */
    public static function render(array $schemas): string
    {
        $out = '';
        foreach ($schemas as $s) {
            if ($s) {
                $out .= '<script type="application/ld+json">' . json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . "</script>\n";
            }
        }
        return $out;
    }

    public static function organization(): array
    {
        $o = [
            '@context' => 'https://schema.org', '@type' => 'Organization', '@id' => absolute_url() . '#organization',
            'name' => setting('site_name', 'Orion Snow'), 'url' => absolute_url(),
            'logo' => absolute_url('assets/brand/orion-snow-icon-512.png'),
        ];
        if ($email = setting('contact_email')) {
            $o['email'] = $email;
        }
        if ($phone = setting('contact_phone')) {
            $o['telephone'] = $phone;
        }
        return $o;
    }

    public static function website(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => absolute_url() . '#website',
                'name' => setting('site_name', 'Orion Snow'), 'url' => absolute_url(), 'inLanguage' => 'en',
                'publisher' => ['@id' => absolute_url() . '#organization']];
    }

    /** From the breadcrumb list used by the views: [[label, path|null], …] – the last item is the current page. */
    public static function breadcrumbs(array $crumbs, string $currentPath): array
    {
        $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => absolute_url()]];
        foreach ($crumbs as $i => [$label, $path]) {
            $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $label, 'item' => absolute_url($path ?? $currentPath)];
        }
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    /** Product listing: the first page of products as an ItemList. */
    public static function itemList(array $cards): array
    {
        if (!$cards) {
            return [];
        }
        return ['@context' => 'https://schema.org', '@type' => 'ItemList',
                'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => absolute_url($c['url']), 'name' => $c['title']],
                    array_values($cards), array_keys(array_values($cards)))];
    }

    /** Product page: one design with all its style numbers, 3 metals × 3 karats. */
    public static function product(array $page, string $description): array
    {
        $d = $page['design'];
        $s = $page['selected'];
        $images = [];
        foreach (array_slice($s['images'], 0, 4) as $im) {
            $images[] = preg_match('#^https?://#', $im['l']) ? $im['l'] : absolute_url(substr($im['l'], strlen(base_path()) + 1));
        }
        $p = [
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $d['title'], 'description' => $description, 'sku' => $s['style'], 'mpn' => $s['style'],
            'image' => $images, 'url' => absolute_url($page['url']),
            'brand' => ['@type' => 'Brand', 'name' => setting('site_name', 'Orion Snow')],
            'category' => $page['top']['name'] . ' > ' . $page['sub']['name'],
            'material' => '10K, 14K or 18K yellow, white or rose gold with diamonds',
        ];
        if (Pricing::display() !== 'hidden') {
            $prices = [];
            foreach ($page['styles'] as $st) {
                foreach ($st['prices'] as $byQ) {
                    foreach ((array)$byQ as $v) {
                        $prices[] = $v;
                    }
                }
            }
            $p['offers'] = [
                '@type' => 'AggregateOffer', 'priceCurrency' => 'EUR',
                'lowPrice' => number_format(min($prices), 2, '.', ''), 'highPrice' => number_format(max($prices), 2, '.', ''),
                'offerCount' => count($page['styles']) * count($page['offer']['metals']) * count($page['offer']['karats']) * count($page['offer']['qualities']),
                'url' => absolute_url($page['url']),
                'seller' => ['@id' => absolute_url() . '#organization'],
            ];
        }
        return $p;
    }
}
