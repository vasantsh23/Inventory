<?php
/**
 * Storefront catalogue: category tree, design cards, live filters and facet counts.
 *
 * A listing scope (all / top category / sub-category) loads its visible products once, groups them
 * into design cards, and filters in PHP. Product-level filters (carat, setting, closure, length, price)
 * keep a design when at least one of its style numbers matches all of them.
 */
final class Catalog
{
    public const PAGE_SIZE = 24;

    /** Carat ranges shown as "Centre stone size" (like the reference site). */
    public const CARAT_BUCKETS = [
        '0-0.99'  => ['Under 1 ct', 0, 0.999],
        '1-1.99'  => ['1.00 – 1.99 ct', 1, 1.999],
        '2-2.99'  => ['2.00 – 2.99 ct', 2, 2.999],
        '3-4.99'  => ['3.00 – 4.99 ct', 3, 4.999],
        '5-9.99'  => ['5.00 – 9.99 ct', 5, 9.999],
        '10-999'  => ['10 ct and more', 10, 999],
    ];

    public const SORTS = [
        'featured'   => 'Featured',
        'price-asc'  => 'Price: low to high',
        'price-desc' => 'Price: high to low',
        'carat-asc'  => 'Carat: low to high',
        'carat-desc' => 'Carat: high to low',
        'name'       => 'Name A–Z',
    ];

    // ------------------------------------------------------------------ category tree

    /** Top categories with their visible sub-categories (cached per request). */
    public static function tree(): array
    {
        static $tree = null;
        if ($tree !== null) {
            return $tree;
        }
        $rows = Database::all(
            'SELECT c.*, i.path_medium AS image, i.path_large AS image_large,
                    (SELECT COUNT(*) FROM designs d WHERE d.category_id = c.id AND d.is_visible = 1
                       AND EXISTS (SELECT 1 FROM products p WHERE p.design_id = d.id AND p.is_visible = 1 AND p.deleted_at IS NULL)) AS designs
             FROM categories c LEFT JOIN images i ON i.id = c.image_id
             WHERE c.is_visible = 1 ORDER BY c.sort_order, c.name');
        $tree = [];
        foreach ($rows as $r) {
            if ($r['parent_id'] === null) {
                $tree[$r['id']] = $r + ['subs' => [], 'url' => 'jewellery/' . $r['slug']];
            }
        }
        foreach ($rows as $r) {
            if ($r['parent_id'] !== null && isset($tree[$r['parent_id']]) && $r['designs'] > 0) {
                $r['url'] = 'jewellery/' . $tree[$r['parent_id']]['slug'] . '/' . $r['slug'];
                $tree[$r['parent_id']]['subs'][] = $r;
                $tree[$r['parent_id']]['designs'] += $r['designs'];
            }
        }
        return $tree = array_values(array_filter($tree, fn($t) => $t['subs']));
    }

    public static function findTop(string $slug): ?array
    {
        foreach (self::tree() as $t) {
            if ($t['slug'] === $slug) {
                return $t;
            }
        }
        return null;
    }

    public static function findSub(array $top, string $slug): ?array
    {
        foreach ($top['subs'] as $s) {
            if ($s['slug'] === $slug) {
                return $s;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ designs in a scope

    /**
     * Design cards for a scope.
     * @param array $scope ['type' => 'all'] | ['type' => 'top', 'id' => n] | ['type' => 'sub', 'id' => n]
     */
    public static function designs(array $scope): array
    {
        $where = 'd.is_visible = 1 AND p.is_visible = 1 AND p.deleted_at IS NULL AND s.is_visible = 1 AND t.is_visible = 1';
        $params = [];
        if ($scope['type'] === 'top') {
            $where .= ' AND t.id = ?';
            $params[] = $scope['id'];
        } elseif ($scope['type'] === 'sub') {
            $where .= ' AND s.id = ?';
            $params[] = $scope['id'];
        } elseif ($scope['type'] === 'ids') {
            $where .= ' AND d.id IN (' . implode(',', array_map('intval', $scope['ids'] ?: [0])) . ')';
        }
        $rows = Database::all(
            "SELECT p.id, p.style_no, p.jewellery_type, p.setting, p.x_type, p.x_type_name, p.carats, p.total_carat,
                    p.mp10, p.mp14, p.mp18, p.price10, p.price14, p.price18, p.collection,
                    d.id AS design_id, d.title, d.slug, d.stone, d.side_stone, d.sort_order, d.is_featured, d.created_at, d.metals, d.karats, d.qualities,
                    s.id AS sub_id, s.name AS sub_name, s.slug AS sub_slug, s.sort_order AS sub_order,
                    t.id AS top_id, t.name AS top_name, t.slug AS top_slug, t.sort_order AS top_order,
                    (SELECT i.path_medium || '|' || COALESCE(i.tone, 'white') FROM product_images pi JOIN images i ON i.id = pi.image_id
                      WHERE pi.product_id = p.id ORDER BY pi.position LIMIT 1) AS img1,
                    (SELECT i.path_medium || '|' || COALESCE(i.tone, 'white') FROM product_images pi JOIN images i ON i.id = pi.image_id
                      WHERE pi.product_id = p.id ORDER BY pi.position LIMIT 1 OFFSET 1) AS img2
             FROM products p
             JOIN designs d ON d.id = p.design_id
             JOIN categories s ON s.id = d.category_id
             JOIN categories t ON t.id = s.parent_id
             WHERE $where
             ORDER BY t.sort_order, s.sort_order, d.sort_order, p.carats, p.id", $params);

        $designs = [];
        foreach ($rows as $r) {
            $id = $r['design_id'];
            if (!isset($designs[$id])) {
                $designs[$id] = [
                    'id' => $id, 'title' => $r['title'], 'slug' => $r['slug'],
                    'stone' => $r['stone'], 'side_stone' => $r['side_stone'],
                    'type' => $r['jewellery_type'], 'collection' => $r['collection'],
                    'top' => ['id' => $r['top_id'], 'name' => $r['top_name'], 'slug' => $r['top_slug']],
                    'sub' => ['id' => $r['sub_id'], 'name' => $r['sub_name'], 'slug' => $r['sub_slug']],
                    'url' => "jewellery/{$r['top_slug']}/{$r['sub_slug']}/{$r['slug']}",
                    'order' => [$r['top_order'], $r['sub_order'], $r['sort_order']],
                    'featured' => (int)$r['is_featured'], 'created_at' => $r['created_at'],
                    'img1' => $r['img1'], 'img2' => null, 'default_style' => $r['style_no'],
                    'offer' => ProductPage::offer($r),
                    'products' => [],
                ];
            }
            $d = &$designs[$id];
            // hover image: second image of the default style, else first image of another style
            if ($d['img2'] === null) {
                if ($r['style_no'] === $d['default_style'] && $r['img2'] && $r['img2'] !== $d['img1']) {
                    $d['img2'] = $r['img2'];
                } elseif ($r['img1'] && $r['img1'] !== $d['img1']) {
                    $d['img2'] = $r['img1'];
                }
            }
            [$pMin, $pMax] = Pricing::range($r, $d['offer']['karats'], $d['offer']['qualities']);
            $d['products'][] = [
                'id' => $r['id'], 'style_no' => $r['style_no'], 'setting' => $r['setting'],
                'x_type' => $r['x_type'], 'x_type_name' => $r['x_type_name'],
                'carats' => (float)$r['carats'], 'total_carat' => $r['total_carat'] !== null ? (float)$r['total_carat'] : null,
                'price_min' => $pMin, 'price_max' => $pMax,
            ];
            unset($d);
        }
        return array_values($designs);
    }

    // ------------------------------------------------------------------ filtering

    /** Normalise filters coming from the browser. */
    public static function cleanFilters(array $f): array
    {
        $list = fn($v) => array_values(array_filter(array_map('strval', (array)$v), fn($x) => $x !== ''));
        return [
            'category'   => $list($f['category'] ?? []),
            'type'       => $list($f['type'] ?? []),
            'shape'      => $list($f['shape'] ?? []),
            'side'       => $list($f['side'] ?? []),
            'setting'    => $list($f['setting'] ?? []),
            'style_type' => $list($f['style_type'] ?? []),
            'length'     => $list($f['length'] ?? []),
            'carat'      => array_values(array_intersect($list($f['carat'] ?? []), array_keys(self::CARAT_BUCKETS))),
            'price_min'  => isset($f['price_min']) && $f['price_min'] !== '' ? (float)$f['price_min'] : null,
            'price_max'  => isset($f['price_max']) && $f['price_max'] !== '' ? (float)$f['price_max'] : null,
            'q'          => trim(mb_substr((string)($f['q'] ?? ''), 0, 80)),
        ];
    }

    /** Does a product match the product-level filters (ignoring the facet $skip)? */
    private static function productMatches(array $p, array $f, ?string $skip): bool
    {
        if ($skip !== 'setting' && $f['setting'] && !in_array((string)$p['setting'], $f['setting'], true)) return false;
        if ($skip !== 'style_type' && $f['style_type'] && !($p['x_type_name'] === 'Style Type' && in_array($p['x_type'], $f['style_type'], true))) return false;
        if ($skip !== 'length' && $f['length'] && !($p['x_type_name'] === 'Length' && in_array($p['x_type'], $f['length'], true))) return false;
        if ($skip !== 'carat' && $f['carat']) {
            $ok = false;
            foreach ($f['carat'] as $k) {
                [, $lo, $hi] = self::CARAT_BUCKETS[$k];
                if ($p['carats'] >= $lo && $p['carats'] <= $hi) { $ok = true; break; }
            }
            if (!$ok) return false;
        }
        if ($skip !== 'price') {
            if ($f['price_min'] !== null && $p['price_max'] < $f['price_min']) return false;
            if ($f['price_max'] !== null && $p['price_min'] > $f['price_max']) return false;
        }
        return true;
    }

    /** Matching products of a design, or [] when the design is filtered out. */
    private static function matchDesign(array $d, array $f, string $categoryLevel, ?string $skip = null): array
    {
        $catValue = $categoryLevel === 'top' ? $d['top']['slug'] : $d['sub']['slug'];
        if ($skip !== 'category' && $f['category'] && !in_array($catValue, $f['category'], true)) return [];
        if ($skip !== 'type' && $f['type'] && !in_array((string)$d['type'], $f['type'], true)) return [];
        if ($skip !== 'shape' && $f['shape'] && !in_array((string)$d['stone'], $f['shape'], true)) return [];
        if ($skip !== 'side' && $f['side'] && !in_array((string)$d['side_stone'], $f['side'], true)) return [];
        if ($f['q'] !== '') {
            $hay = strtolower($d['title'] . ' ' . $d['sub']['name'] . ' ' . $d['top']['name'] . ' '
                . implode(' ', array_column($d['products'], 'style_no')));
            foreach (preg_split('/\s+/', strtolower($f['q'])) as $word) {
                if ($word !== '' && strpos($hay, $word) === false) return [];
            }
        }
        return array_values(array_filter($d['products'], fn($p) => self::productMatches($p, $f, $skip)));
    }

    /**
     * Filter + facet + sort + page.
     * @return array ['items' => cards for the page, 'total' => n, 'facets' => [...], 'price' => [min, max], 'page' => n, 'pages' => n]
     */
    public static function search(array $scope, array $filters, string $sort = 'featured', int $page = 1): array
    {
        $designs = self::designs($scope);
        $f = self::cleanFilters($filters);
        $categoryLevel = $scope['type'] === 'all' ? 'top' : 'sub';

        // results
        $results = [];
        foreach ($designs as $d) {
            $m = self::matchDesign($d, $f, $categoryLevel);
            if ($m) {
                $results[] = self::card($d, $m);
            }
        }
        self::sort($results, $sort);

        // facets: each counted with every other filter applied
        $facets = [
            'category'   => self::facet($designs, $f, $categoryLevel, 'category', fn($d, $ps) => [
                $categoryLevel === 'top' ? $d['top']['slug'] : $d['sub']['slug'] =>
                $categoryLevel === 'top' ? $d['top']['name'] : $d['sub']['name']]),
            'type'       => self::facet($designs, $f, $categoryLevel, 'type', fn($d, $ps) => [(string)$d['type'] => title_case($d['type'])]),
            'shape'      => self::facet($designs, $f, $categoryLevel, 'shape', fn($d, $ps) => [(string)$d['stone'] => title_case($d['stone'])]),
            'side'       => self::facet($designs, $f, $categoryLevel, 'side', fn($d, $ps) => $d['side_stone'] ? [$d['side_stone'] => title_case($d['side_stone'])] : []),
            'setting'    => self::facet($designs, $f, $categoryLevel, 'setting', fn($d, $ps) => self::values($ps, fn($p) => $p['setting'] ? [$p['setting'] => title_case($p['setting'])] : [])),
            'style_type' => self::facet($designs, $f, $categoryLevel, 'style_type', fn($d, $ps) => self::values($ps, fn($p) => $p['x_type_name'] === 'Style Type' ? [$p['x_type'] => title_case($p['x_type'])] : [])),
            'length'     => self::facet($designs, $f, $categoryLevel, 'length', fn($d, $ps) => self::values($ps, fn($p) => $p['x_type_name'] === 'Length' ? [$p['x_type'] => strtolower(title_case($p['x_type']))] : [])),
            'carat'      => self::facet($designs, $f, $categoryLevel, 'carat', fn($d, $ps) => self::values($ps, function ($p) {
                foreach (self::CARAT_BUCKETS as $k => [$label, $lo, $hi]) {
                    if ($p['carats'] >= $lo && $p['carats'] <= $hi) return [$k => $label];
                }
                return [];
            })),
        ];
        // keep the bucket order for carat, natural order for lengths
        $facets['carat'] = array_replace(array_intersect_key(array_fill_keys(array_keys(self::CARAT_BUCKETS), null), $facets['carat']), $facets['carat']);
        uksort($facets['length'], fn($a, $b) => (float)$a <=> (float)$b);

        // full price range of the scope (for the slider bounds)
        $all = array_merge(...array_map(fn($d) => $d['products'], $designs ?: [['products' => []]]));
        $priceRange = $all ? [floor(min(array_column($all, 'price_min'))), ceil(max(array_column($all, 'price_max')))] : [0, 0];

        $total = count($results);
        $pages = max(1, (int)ceil($total / self::PAGE_SIZE));
        $page = max(1, min($page, $pages));
        return [
            'items' => array_slice($results, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE),
            'total' => $total, 'page' => $page, 'pages' => $pages,
            'facets' => $facets, 'price' => $priceRange, 'filters' => $f, 'sort' => $sort,
        ];
    }

    private static function values(array $products, callable $fn): array
    {
        $out = [];
        foreach ($products as $p) {
            $out += $fn($p);
        }
        return $out;
    }

    /** value => ['label' => …, 'count' => designs] for one facet. */
    private static function facet(array $designs, array $f, string $level, string $name, callable $valuesOf): array
    {
        $out = [];
        foreach ($designs as $d) {
            $ps = self::matchDesign($d, $f, $level, $name);
            if (!$ps) {
                continue;
            }
            foreach ($valuesOf($d, $ps) as $value => $label) {
                if ($value === '' || $value === null) continue;
                $out[$value] ??= ['label' => $label, 'count' => 0];
                $out[$value]['count']++;
            }
        }
        if (!in_array($name, ['carat', 'category'], true)) {
            // alphabetical, but "Mixed" always comes last
            uasort($out, fn($a, $b) => [strcasecmp($a['label'], 'Mixed') === 0, $a['label']] <=> [strcasecmp($b['label'], 'Mixed') === 0, $b['label']]);
        }
        return $out;
    }

    private static function imgPath(?string $v): ?string
    {
        return $v === null ? null : explode('|', $v)[0];
    }

    private static function imgTone(?string $v): string
    {
        return $v === null ? 'white' : (explode('|', $v)[1] ?? 'white');
    }

    /** Card data from a design and its matching style numbers. */
    public static function card(array $d, array $matching): array
    {
        $carats = array_column($matching, 'carats');
        return [
            'id' => $d['id'], 'title' => $d['title'], 'url' => $d['url'],
            'sub' => $d['sub']['name'], 'top' => $d['top']['name'],
            // images are stored as "path|tone" (tone = metal colour in the photo: yellow / white)
            'img1' => self::imgPath($d['img1']), 'tone1' => self::imgTone($d['img1']),
            'img2' => self::imgPath($d['img2']), 'tone2' => self::imgTone($d['img2']),
            'style' => $matching[0]['style_no'], 'default_style' => $d['default_style'],
            'styles' => count($d['products']),
            'carat_min' => min($carats), 'carat_max' => max($carats),
            'price_min' => min(array_column($matching, 'price_min')),
            'price_max' => max(array_column($matching, 'price_max')),
            'order' => $d['order'], 'featured' => $d['featured'], 'created_at' => $d['created_at'],
            'metals' => $d['offer']['metals'], 'karats' => $d['offer']['karats'],
        ];
    }

    private static function sort(array &$items, string $sort): void
    {
        $cmp = [
            'price-asc'  => fn($a, $b) => $a['price_min'] <=> $b['price_min'],
            'price-desc' => fn($a, $b) => $b['price_min'] <=> $a['price_min'],
            'carat-asc'  => fn($a, $b) => $a['carat_min'] <=> $b['carat_min'],
            'carat-desc' => fn($a, $b) => $b['carat_max'] <=> $a['carat_max'],
            'name'       => fn($a, $b) => strcmp($a['title'], $b['title']),
        ][$sort] ?? fn($a, $b) => [$b['featured'], $a['order']] <=> [$a['featured'], $b['order']];
        usort($items, $cmp);
    }

    /** A few cards spread over the categories (home page "featured" grid). */
    public static function featured(int $limit = 8): array
    {
        $designs = self::designs(['type' => 'all']);
        $picked = [];
        $seen = [];
        foreach ($designs as $d) {                       // featured flag first
            if ($d['featured']) { $picked[] = $d; $seen[$d['sub']['id']] = true; }
        }
        foreach ($designs as $d) {                       // then one per sub-category
            if (count($picked) >= $limit) break;
            if (!isset($seen[$d['sub']['id']])) { $picked[] = $d; $seen[$d['sub']['id']] = true; }
        }
        return array_map(fn($d) => self::card($d, $d['products']), array_slice($picked, 0, $limit));
    }
}
