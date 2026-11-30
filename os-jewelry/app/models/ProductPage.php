<?php
/**
 * Data for the product (design) page.
 * A design = one product group + centre stone + side stone. It holds several style numbers that differ
 * by carat and by "style type" (earring back) or length. Other shapes / side stones of the same product
 * group are separate designs and are linked from the page.
 */
final class ProductPage
{
    public const METAL_SLUG = ['Yellow Gold' => 'yellow', 'White Gold' => 'white', 'Rose Gold' => 'rose'];

    /** Order used everywhere to pick the default style number of a design. */
    public const DEFAULT_ORDER = 'p.carats, p.x_type, p.id';

    public static function load(array $top, array $sub, string $designSlug, ?string $styleSlug): ?array
    {
        $design = Database::one('SELECT * FROM designs WHERE slug = ? AND category_id = ? AND is_visible = 1', [$designSlug, $sub['id']]);
        if (!$design) {
            return null;
        }
        $rows = Database::all('SELECT p.* FROM products p WHERE p.design_id = ? AND p.is_visible = 1 AND p.deleted_at IS NULL
                               ORDER BY ' . self::DEFAULT_ORDER, [$design['id']]);
        if (!$rows) {
            return null;
        }
        $designUrl = $sub['url'] . '/' . $design['slug'];
        $offer = self::offer($design);

        // images of all styles in one query
        $ids = array_column($rows, 'id');
        $imgs = [];
        foreach (Database::all('SELECT pi.product_id, pi.role, i.path_large, i.path_medium, i.path_thumb, i.tone, i.alt
                                FROM product_images pi JOIN images i ON i.id = pi.image_id
                                WHERE pi.product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
                                ORDER BY pi.product_id, pi.position', $ids) as $im) {
            $imgs[$im['product_id']][] = $im;
        }

        $styles = [];
        foreach ($rows as $r) {
            $prices = Pricing::matrix($r, $offer['karats'], $offer['qualities']);   // [karat][quality id]
            $images = array_map(fn($im) => [
                'l' => url($im['path_large']), 'm' => url($im['path_medium']), 't' => url($im['path_thumb']),
                'tone' => $im['tone'] ?: 'white', 'role' => $im['role'], 'alt' => $im['alt'] ?: null,
            ], $imgs[$r['id']] ?? []);
            $styles[] = [
                'id'      => (int)$r['id'],
                'style'   => $r['style_no'],
                'url'     => url($designUrl . '/' . strtolower($r['style_no'])),
                'carats'  => (float)$r['carats'],
                'total'   => $r['total_carat'] !== null ? (float)$r['total_carat'] : null,
                'xtype'   => (string)$r['x_type'],
                'xlabel'  => title_case((string)$r['x_type']),
                'xname'   => (string)($r['x_type_name'] ?: ''),
                'setting' => title_case((string)$r['setting']),
                'type'    => title_case((string)$r['jewellery_type']),
                'grams'   => ['10K' => (float)$r['mp10'], '14K' => (float)$r['mp14'], '18K' => (float)$r['mp18']],
                'prices'  => $prices,
                'images'  => $images,
                'video'   => $r['video_url'] ?: null,
            ];
        }

        $selected = $styles[0];
        if ($styleSlug !== null) {
            $found = array_values(array_filter($styles, fn($s) => strtolower($s['style']) === $styleSlug));
            if (!$found) {
                return null;
            }
            $selected = $found[0];
        }

        $xtypes = array_values(array_unique(array_filter(array_column($styles, 'xtype'), 'strlen')));
        $xname = $styles[0]['xname'] ?: 'Style Type';
        if ($xname === 'Style Type' && $top['slug'] === 'earrings') {
            $xname = 'Earring Back';
        }
        // style-type thumbnails (push back / screw back photos when present)
        $xImages = [];
        foreach ($xtypes as $x) {
            foreach ($styles as $s) {
                if ($s['xtype'] !== $x) {
                    continue;
                }
                $role = slugify($x);
                foreach ($s['images'] as $im) {
                    if ($im['role'] === $role) {
                        $xImages[$x] = $im['t'];
                        break 2;
                    }
                }
                $xImages[$x] = $xImages[$x] ?? ($s['images'][0]['t'] ?? null);
            }
        }

        return [
            'design'   => $design,
            'offer'    => $offer,
            'top'      => $top,
            'sub'      => $sub,
            'url'      => $designUrl,
            'styles'   => $styles,
            'selected' => $selected,
            'xtypes'   => $xtypes,
            'xname'    => $xname,
            'xImages'  => $xImages,
            'isLength' => $xname === 'Length',
            'shapes'   => self::siblings($design, 'stone'),
            'sides'    => self::siblings($design, 'side_stone'),
            'view360'  => self::view360($selected['style']),
            'related'  => self::related($design, $sub),
        ];
    }

    /**
     * Other designs of the same product group that differ in centre stone ('stone') or side stone ('side_stone').
     * For shapes, the side stone relation is kept where possible (e.g. Emerald with Emerald sides → Oval with Oval sides).
     */
    private static function siblings(array $design, string $field): array
    {
        $rows = Database::all(
            "SELECT d.id, d.title, d.slug, d.stone, d.side_stone, s.slug AS sub_slug, t.slug AS top_slug,
                    (SELECT i.path_thumb FROM products p JOIN product_images pi ON pi.product_id = p.id JOIN images i ON i.id = pi.image_id
                      WHERE p.design_id = d.id AND p.is_visible = 1 AND p.deleted_at IS NULL ORDER BY " . self::DEFAULT_ORDER . ", pi.position LIMIT 1) AS thumb
             FROM designs d JOIN categories s ON s.id = d.category_id JOIN categories t ON t.id = s.parent_id
             WHERE d.product_group = ? AND d.is_visible = 1 AND s.is_visible = 1
               AND EXISTS (SELECT 1 FROM products p WHERE p.design_id = d.id AND p.is_visible = 1 AND p.deleted_at IS NULL)
             ORDER BY d.stone, d.side_stone", [$design['product_group']]);

        $out = [];
        if ($field === 'stone') {
            $sameSideAsStone = $design['side_stone'] !== null && $design['side_stone'] === $design['stone'];
            foreach ($rows as $r) {
                $score = $r['id'] === $design['id'] ? 100
                    : (($sameSideAsStone && $r['side_stone'] === $r['stone']) ? 3
                    : ($r['side_stone'] === $design['side_stone'] ? 2 : ($r['side_stone'] === null ? 1 : 0)));
                if (!isset($out[$r['stone']]) || $score > $out[$r['stone']]['score']) {
                    $out[$r['stone']] = $r + ['score' => $score];
                }
            }
        } else {
            foreach ($rows as $r) {
                if ($r['stone'] === $design['stone']) {
                    $out[(string)$r['side_stone']] = $r + ['score' => 0];
                }
            }
        }
        if (count($out) < 2) {
            return [];
        }
        $list = [];
        foreach ($out as $value => $r) {
            $list[] = [
                'value'   => (string)$value,
                'label'   => $value === '' ? 'None' : title_case((string)$value),
                'url'     => "jewellery/{$r['top_slug']}/{$r['sub_slug']}/{$r['slug']}",
                'current' => (int)$r['id'] === (int)$design['id'],
                'thumb'   => $r['thumb'],
                'icon'    => $value !== '' && in_array(strtolower((string)$value), ['asscher', 'emerald', 'heart', 'marquise', 'oval', 'pear', 'princess', 'round'], true)
                    ? 'shape-' . strtolower((string)$value) : null,
            ];
        }
        return $list;
    }

    /** 360° frames or 3D model from assets/360/<STYLE>/ (see includes/view360.php). */
    private static function view360(string $style): ?array
    {
        require_once APP_ROOT . '/includes/view360.php';
        $v = load_360($style, ['yellow-gold', 'white-gold', 'rose-gold']);
        if ($v && $v['mode'] === 'frames') {
            foreach ($v['sets'] as $k => $frames) {
                $v['sets'][$k] = array_map('url', $frames);
            }
        } elseif ($v) {
            $v['src'] = url($v['src']);
        }
        return $v;
    }

    /** Up to 8 other designs from the same collection (fallback: same category). */
    private static function related(array $design, array $sub): array
    {
        $items = Catalog::search(['type' => 'sub', 'id' => (int)$sub['id']], [], 'featured', 1)['items'];
        $items = array_values(array_filter($items, fn($c) => (int)$c['id'] !== (int)$design['id']));
        if (count($items) < 4) {
            $more = Catalog::search(['type' => 'top', 'id' => (int)$sub['parent_id']], [], 'featured', 1)['items'];
            $have = array_column($items, 'id');
            foreach ($more as $c) {
                if ((int)$c['id'] !== (int)$design['id'] && !in_array($c['id'], $have, true)) {
                    $items[] = $c;
                }
            }
        }
        return array_slice($items, 0, 8);
    }

    /** Readable description when the admin has not written one. */
    /** Description as safe HTML for the product page (admin rich text, or the generated text). */
    public static function descriptionHtml(array $page): string
    {
        $d = $page['design'];
        return !empty($d['description']) ? Html::clean($d['description']) : Html::fromText(self::description($page));
    }

    /** Description as plain text (meta tags, structured data). */
    public static function description(array $page): string
    {
        $d = $page['design'];
        if (!empty($d['description'])) {
            return Html::toText(Html::clean($d['description']));
        }
        $s = $page['selected'];
        $carats = array_unique(array_column($page['styles'], 'carats'));
        sort($carats);
        $range = count($carats) > 1
            ? self::ct(min($carats)) . ' to ' . self::ct(max($carats)) . ' ct'
            : self::ct($carats[0]) . ' ct';
        $shape = $d['stone'] && $d['stone'] !== 'MIXED' ? strtolower(title_case($d['stone'])) . '-cut' : 'mixed-cut';
        $text = "This " . strtolower($page['sub']['name']) . " design features a {$shape} centre diamond"
            . ($d['side_stone'] ? ' with ' . strtolower(title_case($d['side_stone'])) . ' side stones' : '')
            . " in a " . strtolower($s['setting'] ?: 'classic') . " setting. It is available from {$range}"
            . (count($page['xtypes']) > 1 ? ', with a choice of ' . strtolower($page['xname']) . ' (' . implode(', ', array_map('title_case', $page['xtypes'])) . ')' : '')
            . ", in " . str_replace(" gold", "", self::karatLabel($page["offer"]["karats"])) . " " . self::metalLabel($page["offer"]["metals"]) . ".";
        return $text . ' Choose your options and send us an enquiry – we reply with availability, the final price and delivery time.';
    }

    /**
     * Metals and karats a product (design) is offered in. designs.metals / designs.karats are comma separated;
     * empty = all. Always returned in the standard order (Yellow, White, Rose / 18K, 14K, 10K).
     */
    public static function offer(?array $design): array
    {
        $pick = function (?string $csv, array $all): array {
            $chosen = array_filter(array_map('trim', explode(',', (string)$csv)));
            $list = array_values(array_intersect($all, $chosen));
            return $list ?: $all;
        };
        // diamond qualities: designs.qualities = comma separated ids (empty = every visible quality)
        $all = Pricing::qualities();
        $ids = array_filter(array_map('intval', explode(',', (string)($design['qualities'] ?? ''))));
        $qualities = array_values(array_filter($all, fn($q) => in_array($q['id'], $ids, true)));
        return ['metals' => $pick($design['metals'] ?? null, Pricing::METALS), 'karats' => $pick($design['karats'] ?? null, Pricing::KARATS),
                'qualities' => $qualities ?: array_values($all)];
    }

    /** The quality selected first: the default quality if offered, otherwise the first one offered. */
    public static function defaultQualityId(array $offer): int
    {
        $def = Pricing::defaultQuality()['id'];
        foreach ($offer['qualities'] as $q) {
            if ($q['id'] === $def) {
                return $def;
            }
        }
        return $offer['qualities'][0]['id'];
    }

    /** Lowest price in a list of styles whose 'prices' are [karat][quality] matrices. */
    public static function lowest(array $styles): float
    {
        $all = [];
        foreach ($styles as $s) {
            foreach ($s['prices'] as $byQ) {
                foreach ((array)$byQ as $v) {
                    $all[] = $v;
                }
            }
        }
        return $all ? min($all) : 0.0;
    }

    /** "10K – 18K gold", "14K & 18K gold", "18K gold" */
    public static function karatLabel(array $karats): string
    {
        $k = array_reverse(array_values($karats));      // 10K … 18K
        if (count($k) === 1) {
            return $k[0] . ' gold';
        }
        return count($k) === 2 ? "{$k[0]} & {$k[1]} gold" : $k[0] . ' – ' . end($k) . ' gold';
    }

    /** "yellow, white or rose gold" for the offered metals */
    public static function metalLabel(array $metals): string
    {
        $m = array_map(fn($x) => strtolower(str_replace(' Gold', '', $x)), $metals);
        $last = array_pop($m);
        return ($m ? implode(', ', $m) . ' or ' : '') . $last . ' gold';
    }

    public static function ct(?float $v): string
    {
        return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.');
    }
}
