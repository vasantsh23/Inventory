<?php
/**
 * The visitor's enquiry selection, kept in the PHP session (replaces a shopping cart).
 * Item: ['key' => unique, 'design_id', 'style_no', 'metal', 'karat', 'quality' (diamond quality id), 'qty', 'note']
 */
final class EnquiryList
{
    private const KEY = 'enquiry_items';

    public static function items(): array
    {
        return $_SESSION[self::KEY] ?? [];
    }

    public static function count(): int
    {
        return count(self::items());
    }

    public static function designIds(): array
    {
        return array_values(array_unique(array_column(self::items(), 'design_id')));
    }

    public static function hasDesign(int $designId): bool
    {
        return in_array($designId, self::designIds(), true);
    }

    /** Metals / karats / diamond qualities offered for a design (Admin → product → Options). */
    private static function offerFor(int $designId): array
    {
        static $cache = [];
        return $cache[$designId] ??= ProductPage::offer(Database::one('SELECT metals, karats, qualities FROM designs WHERE id = ?', [$designId]));
    }

    /** A quality id that is offered (the requested one, otherwise the default one). */
    private static function qualityFor(array $offer, $quality): int
    {
        foreach ($offer['qualities'] as $q) {
            if ($quality !== null && $quality !== '' && $q['id'] === (int)$quality) {
                return $q['id'];
            }
        }
        return ProductPage::defaultQualityId($offer);
    }

    private static function keyOf(array $it): string
    {
        return "{$it['style_no']}|{$it['metal']}|{$it['karat']}|{$it['quality']}";
    }

    /** Add a style number (default metal Yellow Gold 18K, default quality). Returns false for unknown / hidden products or options not offered. */
    public static function add(string $styleNo, string $metal = 'Yellow Gold', string $karat = '18K', int $qty = 1, $quality = null): bool
    {
        $p = Database::one('SELECT p.id, p.design_id FROM products p JOIN designs d ON d.id = p.design_id
                            WHERE p.style_no = ? AND p.is_visible = 1 AND p.deleted_at IS NULL AND d.is_visible = 1', [$styleNo]);
        if (!$p) {
            return false;
        }
        $offer = self::offerFor((int)$p['design_id']);
        if (!in_array($metal, $offer['metals'], true) || !in_array($karat, $offer['karats'], true)) {
            return false;
        }
        $qid = self::qualityFor($offer, $quality);
        $key = self::keyOf(['style_no' => $styleNo, 'metal' => $metal, 'karat' => $karat, 'quality' => $qid]);
        $items = self::items();
        if (isset($items[$key])) {
            $items[$key]['qty'] = min(99, $items[$key]['qty'] + $qty);
        } else {
            $items[$key] = ['key' => $key, 'design_id' => (int)$p['design_id'], 'style_no' => $styleNo,
                            'metal' => $metal, 'karat' => $karat, 'quality' => $qid, 'qty' => max(1, min(99, $qty)), 'note' => ''];
        }
        $_SESSION[self::KEY] = $items;
        return true;
    }

    /** Add the default style of a design (lowest carat) – used by the checkbox on product cards. */
    public static function addDesign(int $designId, string $metal = ''): bool
    {
        $style = Database::value('SELECT p.style_no FROM products p WHERE p.design_id = ? AND p.is_visible = 1
                                  AND p.deleted_at IS NULL ORDER BY ' . ProductPage::DEFAULT_ORDER . ' LIMIT 1', [$designId]);
        $offer = self::offerFor($designId);
        if (!in_array($metal, $offer['metals'], true)) {
            $metal = $offer['metals'][0];
        }
        $karat = in_array('18K', $offer['karats'], true) ? '18K' : $offer['karats'][0];
        return $style ? self::add($style, $metal, $karat) : false;
    }

    public static function removeDesign(int $designId): void
    {
        $_SESSION[self::KEY] = array_filter(self::items(), fn($i) => $i['design_id'] !== $designId);
    }

    public static function remove(string $key): void
    {
        $items = self::items();
        unset($items[$key]);
        $_SESSION[self::KEY] = $items;
    }

    /**
     * Change metal / karat / quantity / note of an item. Changing metal or karat changes the key;
     * when that combination is already in the list the two lines are merged. Returns the new key or null.
     */
    public static function update(string $key, array $changes): ?string
    {
        $items = self::items();
        if (!isset($items[$key])) {
            return null;
        }
        $it = $items[$key];
        $offer = self::offerFor((int)$it['design_id']);
        if (isset($changes['metal']) && in_array($changes['metal'], $offer['metals'], true)) {
            $it['metal'] = $changes['metal'];
        }
        if (isset($changes['karat']) && in_array($changes['karat'], $offer['karats'], true)) {
            $it['karat'] = $changes['karat'];
        }
        if (isset($changes['quality'])) {
            $it['quality'] = self::qualityFor($offer, $changes['quality']);
        } elseif (!isset($it['quality'])) {
            $it['quality'] = self::qualityFor($offer, null);
        }
        if (isset($changes['qty'])) {
            $it['qty'] = max(1, min(99, (int)$changes['qty']));
        }
        if (isset($changes['note'])) {
            $it['note'] = mb_substr(trim((string)$changes['note']), 0, 500);
        }
        $newKey = self::keyOf($it);
        $it['key'] = $newKey;
        $out = [];
        foreach ($items as $k => $row) {       // keep the list order
            if ($k === $key) {
                $out[$newKey] = isset($out[$newKey]) ? array_merge($out[$newKey], ['qty' => min(99, $out[$newKey]['qty'] + $it['qty'])]) : $it;
            } elseif ($k === $newKey) {
                $out[$newKey] = isset($out[$newKey]) ? array_merge($out[$newKey], ['qty' => min(99, $out[$newKey]['qty'] + $row['qty'])]) : $row;
            } else {
                $out[$k] = $row;
            }
        }
        $_SESSION[self::KEY] = $out;
        return $newKey;
    }

    public static function clear(): void
    {
        $_SESSION[self::KEY] = [];
    }

    /** Items with product data for display (title, image, url, chosen options). */
    public static function detailed(): array
    {
        $out = [];
        foreach (self::items() as $i) {
            $row = Database::one(
                'SELECT p.*, d.title, d.slug, d.metals, d.karats, d.qualities, s.slug AS sub_slug, s.name AS sub_name, t.slug AS top_slug,
                        im.path_thumb AS thumb, im.path_medium AS image, im.tone
                 FROM products p JOIN designs d ON d.id = p.design_id
                 JOIN categories s ON s.id = d.category_id JOIN categories t ON t.id = s.parent_id
                 LEFT JOIN images im ON im.id = (SELECT pi.image_id FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position LIMIT 1)
                 WHERE p.style_no = ? AND p.deleted_at IS NULL', [$i['style_no']]);
            if ($row) {
                $offer = ProductPage::offer($row);
                $i['quality'] = self::qualityFor($offer, $i['quality'] ?? null);   // older sessions / quality removed
                $q = Pricing::quality($i['quality']);
                $out[] = $i + [
                    'title' => $row['title'], 'thumb' => $row['thumb'], 'image' => $row['image'], 'tone' => $row['tone'] ?: 'white',
                    'carats' => (float)$row['carats'], 'total' => $row['total_carat'] !== null ? (float)$row['total_carat'] : null,
                    'x_type' => title_case((string)$row['x_type']), 'sub' => $row['sub_name'],
                    'prices' => Pricing::matrix($row, $offer['karats'], $offer['qualities']),     // [karat][quality id]
                    'price' => Pricing::forProduct($row, [$i['karat']], $q)[$i['karat']] ?? 0.0,
                    'quality_name' => $q['name'],
                    'metals' => $offer['metals'], 'karats' => $offer['karats'],
                    'qualities' => array_map(fn($x) => ['id' => $x['id'], 'name' => $x['name']], $offer['qualities']),
                    'url' => "jewellery/{$row['top_slug']}/{$row['sub_slug']}/{$row['slug']}/" . strtolower($row['style_no']),
                ];
            }
        }
        return $out;
    }
}
