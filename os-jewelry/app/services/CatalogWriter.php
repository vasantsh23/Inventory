<?php
/**
 * Writes to the catalogue for the admin: one style number (manual form or import row), images, trash.
 * Uses the same rules as the first import (CatalogueImporter):
 *  - a style number is unique
 *  - a design = PRODUCT GROUP + STONE + SIDE STONE; its category comes from the collection mapping
 */
final class CatalogWriter
{
    /** Spreadsheet / CSV columns (database layout, 21 columns). */
    public const COLUMNS = ['STYLE NO', 'JEWELLERY TYPE', 'SETTING', 'STONE', 'X TYPE', 'CARATS', 'MP-10', 'MP-14', 'MP-18',
        'TOTAL CARAT', 'SIDE STONE', 'X TYPE NAME', 'COLLECTION', 'PRODUCT GROUP', 'PRODUCT TITLE',
        'IMAGE 1 (MAIN)', 'IMAGE 2', 'IMAGE 3', 'IMAGE 4', 'IMAGE 5', 'VIDEO URL'];

    /** Column => products field (the image columns are handled separately). */
    public const FIELD = [
        'JEWELLERY TYPE' => 'jewellery_type', 'SETTING' => 'setting', 'STONE' => 'stone', 'X TYPE' => 'x_type',
        'CARATS' => 'carats', 'MP-10' => 'mp10', 'MP-14' => 'mp14', 'MP-18' => 'mp18', 'TOTAL CARAT' => 'total_carat',
        'SIDE STONE' => 'side_stone', 'X TYPE NAME' => 'x_type_name', 'COLLECTION' => 'collection',
        'PRODUCT TITLE' => 'title', 'VIDEO URL' => 'video_url',
    ];
    private const NUMERIC = ['carats', 'mp10', 'mp14', 'mp18', 'total_carat'];
    private const UPPER = ['jewellery_type', 'setting', 'stone', 'x_type', 'side_stone', 'collection'];

    /**
     * Normalises one row (column names as in COLUMNS) and validates it.
     * @return array{data: array, group: string, style: string, images: array, errors: array}
     */
    public static function normalise(array $row): array
    {
        $get = fn($k) => trim((string)($row[$k] ?? ''));
        $data = [];
        $errors = [];
        foreach (self::FIELD as $col => $field) {
            $v = $get($col);
            if (in_array($field, self::NUMERIC, true)) {
                $v = str_replace(',', '.', $v);
                if ($v !== '' && !is_numeric($v)) {
                    $errors[] = "$col is not a number";
                }
                $v = $v === '' ? null : round((float)$v, 4);
            } elseif (in_array($field, self::UPPER, true)) {
                $v = $v === '' ? null : mb_strtoupper(preg_replace('/\s+/', ' ', $v));
            } else {
                $v = $v === '' ? null : $v;
            }
            $data[$field] = $v;
        }
        $style = mb_strtoupper($get('STYLE NO'));
        $group = mb_strtoupper($get('PRODUCT GROUP'));
        if (!preg_match('/^[A-Z0-9][A-Z0-9\-\/]{1,40}$/', $style)) {
            $errors[] = 'STYLE NO is missing or invalid';
        }
        if ($group === '') {
            $errors[] = 'PRODUCT GROUP is missing';
        }
        if (!$data['stone']) {
            $errors[] = 'STONE is missing';
        }
        if (!$data['collection']) {
            $errors[] = 'COLLECTION is missing';
        } elseif (!self::collectionCategory($data['collection'])) {
            $errors[] = "Unknown collection \"{$data['collection']}\" – map it to a category under Categories first";
        }
        foreach (['mp10', 'mp14', 'mp18'] as $f) {
            if ($data[$f] !== null && ($data[$f] < 0 || $data[$f] > 500)) {
                $errors[] = strtoupper($f) . ' looks wrong';
            }
        }
        if ($data['video_url'] !== null && !preg_match('#^https?://#i', $data['video_url'])) {
            $errors[] = 'VIDEO URL must start with http(s)://';
        }
        $images = [];
        foreach (['IMAGE 1 (MAIN)', 'IMAGE 2', 'IMAGE 3', 'IMAGE 4', 'IMAGE 5'] as $c) {
            if ($get($c) !== '') {
                $images[] = $get($c);
            }
        }
        return ['data' => $data, 'group' => $group, 'style' => $style, 'images' => $images, 'errors' => $errors];
    }

    public static function collectionCategory(string $collection): ?int
    {
        $id = Database::value('SELECT category_id FROM collections WHERE name = ?', [mb_strtoupper($collection)]);
        return $id ? (int)$id : null;
    }

    /** Creates or updates a style number. Returns ['id' => product id, 'created' => bool, 'changed' => bool]. */
    public static function saveStyle(array $n, ?int $productId = null): array
    {
        return Database::transaction(function () use ($n, $productId) {
            $d = $n['data'];
            $designId = self::designFor($n['group'], $d['stone'], $d['side_stone'], $d['collection'], $n['style']);
            $fields = $d + ['design_id' => $designId];

            $existing = $productId
                ? Database::one('SELECT * FROM products WHERE id = ?', [$productId])
                : Database::one('SELECT * FROM products WHERE style_no = ?', [$n['style']]);

            if ($existing) {
                if ($n['style'] !== $existing['style_no']) {
                    if (Database::value('SELECT 1 FROM products WHERE style_no = ? AND id <> ?', [$n['style'], $existing['id']])) {
                        throw new RuntimeException("Style number {$n['style']} already exists.");
                    }
                    $fields['style_no'] = $n['style'];
                }
                $changed = false;
                foreach ($fields as $k => $v) {
                    if ((string)$existing[$k] !== (string)$v && !(is_numeric($existing[$k]) && is_numeric($v) && (float)$existing[$k] === (float)$v)) {
                        $changed = true;
                        break;
                    }
                }
                if ($changed) {
                    $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
                    Database::run("UPDATE products SET $sets, updated_at = :updated_at WHERE id = :id",
                        $fields + ['updated_at' => now(), 'id' => $existing['id']]);
                    self::cleanupDesign((int)$existing['design_id']);
                }
                return ['id' => (int)$existing['id'], 'created' => false, 'changed' => $changed];
            }
            $id = Database::insert('products', $fields + ['style_no' => $n['style'], 'is_visible' => 1,
                'created_at' => now(), 'updated_at' => now()]);
            return ['id' => $id, 'created' => true, 'changed' => true];
        });
    }

    /** Which existing fields would change (for the import preview). */
    public static function diff(array $n): array
    {
        $p = Database::one('SELECT p.*, d.product_group FROM products p JOIN designs d ON d.id = p.design_id WHERE p.style_no = ?', [$n['style']]);
        if (!$p) {
            return ['new' => true, 'fields' => []];
        }
        $changes = [];
        foreach ($n['data'] as $k => $v) {
            $old = $p[$k];
            $same = (string)$old === (string)$v || (is_numeric($old) && is_numeric($v) && abs((float)$old - (float)$v) < 0.00001);
            if (!$same) {
                $changes[] = $k;
            }
        }
        if ($p['product_group'] !== $n['group']) {
            $changes[] = 'product_group';
        }
        return ['new' => false, 'fields' => $changes, 'deleted' => $p['deleted_at'] !== null];
    }

    /** Finds or creates the design (group + stone + side stone) and keeps its category in line with the collection. */
    private static function designFor(string $group, ?string $stone, ?string $side, string $collection, string $style): int
    {
        $categoryId = self::collectionCategory($collection);
        if (!$categoryId) {
            throw new RuntimeException("Unknown collection \"$collection\".");
        }
        $id = Database::value('SELECT id FROM designs WHERE product_group = ? AND stone IS ? AND side_stone IS ?', [$group, $stone, $side]);
        if ($id) {
            Database::run('UPDATE designs SET category_id = ?, updated_at = ? WHERE id = ? AND category_id IS NOT ?', [$categoryId, now(), $id, $categoryId]);
            return (int)$id;
        }
        $title = CatalogueImporter::designTitle(['COLLECTION' => $collection, 'STONE' => $stone, 'SIDE STONE' => $side,
                                                  'PRODUCT GROUP' => $group, 'STYLE NO' => $style]);
        $slug = slugify($title) . '-' . strtolower($style);
        $n = 1;
        while (Database::value('SELECT 1 FROM designs WHERE slug = ?', [$slug])) {
            $slug = slugify($title) . '-' . strtolower($style) . '-' . (++$n);
        }
        $order = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM designs');
        return Database::insert('designs', [
            'category_id' => $categoryId, 'product_group' => $group, 'stone' => $stone, 'side_stone' => $side,
            'title' => $title, 'slug' => $slug, 'sort_order' => $order, 'is_visible' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** Removes a design that no longer has any style numbers (also in the trash). */
    public static function cleanupDesign(int $designId): void
    {
        if (!Database::value('SELECT 1 FROM products WHERE design_id = ?', [$designId])) {
            Database::run('DELETE FROM designs WHERE id = ?', [$designId]);
        }
    }

    // ------------------------------------------------------------------ images

    /** Adds image files (paths) to a style, after its existing images. Returns the number added. */
    public static function addImages(int $productId, array $paths, bool $replace = false): int
    {
        return Database::transaction(function () use ($productId, $paths, $replace) {
            if ($replace) {
                Database::run('DELETE FROM product_images WHERE product_id = ?', [$productId]);
            }
            $pos = (int)Database::value('SELECT COALESCE(MAX(position), 0) FROM product_images WHERE product_id = ?', [$productId]);
            $n = 0;
            $uploads = str_replace('\\', '/', (string)realpath(APP_ROOT . '/uploads/images'));
            foreach ($paths as $name => $path) {
                $real = str_replace('\\', '/', (string)realpath($path));
                $imageId = null;
                if ($uploads !== '' && strpos($real, $uploads . '/') === 0) {
                    // one of our own stored images: reuse it instead of converting the WebP again
                    $rel = 'uploads/images/' . substr($real, strlen($uploads) + 1);
                    $imageId = Database::value('SELECT id FROM images WHERE path_large = ? OR path_medium = ? OR path_thumb = ?', [$rel, $rel, $rel]);
                }
                $imageId = $imageId ? (int)$imageId : ImageProcessor::import($path, is_string($name) ? $name : basename($path));
                if (Database::value('SELECT 1 FROM product_images WHERE product_id = ? AND image_id = ?', [$productId, $imageId])) {
                    continue;
                }
                Database::insert('product_images', ['product_id' => $productId, 'image_id' => $imageId, 'position' => ++$pos,
                    'role' => $pos === 1 ? 'main' : 'photo']);
                $n++;
            }
            return $n;
        });
    }

    /** up | down | main | remove for one image of a style. */
    public static function imageAction(int $productId, int $imageId, string $action): void
    {
        Database::transaction(function () use ($productId, $imageId, $action) {
            $ids = array_map('intval', array_column(Database::all('SELECT image_id FROM product_images WHERE product_id = ? ORDER BY position', [$productId]), 'image_id'));
            $i = array_search($imageId, $ids, true);
            if ($i === false) {
                return;
            }
            if ($action === 'remove') {
                array_splice($ids, $i, 1);
            } elseif ($action === 'main') {
                array_splice($ids, $i, 1);
                array_unshift($ids, $imageId);
            } elseif ($action === 'up' && $i > 0) {
                [$ids[$i - 1], $ids[$i]] = [$ids[$i], $ids[$i - 1]];
            } elseif ($action === 'down' && $i < count($ids) - 1) {
                [$ids[$i + 1], $ids[$i]] = [$ids[$i], $ids[$i + 1]];
            }
            $roles = [];
            foreach (Database::all('SELECT image_id, role FROM product_images WHERE product_id = ?', [$productId]) as $r) {
                $roles[(int)$r['image_id']] = $r['role'];
            }
            Database::run('DELETE FROM product_images WHERE product_id = ?', [$productId]);
            foreach ($ids as $p => $id) {
                Database::insert('product_images', ['product_id' => $productId, 'image_id' => $id, 'position' => $p + 1,
                    'role' => $p === 0 ? 'main' : (($roles[$id] ?? 'photo') === 'main' ? 'photo' : ($roles[$id] ?? 'photo'))]);
            }
        });
        self::removeUnusedImages();
    }

    /** Deletes image files that no product or category uses any more. */
    public static function removeUnusedImages(): int
    {
        $rows = Database::all('SELECT id, path_large, path_medium, path_thumb FROM images
                               WHERE keep = 0 AND id NOT IN (SELECT image_id FROM product_images) AND id NOT IN (SELECT image_id FROM categories WHERE image_id IS NOT NULL)');
        foreach ($rows as $r) {
            foreach (['path_large', 'path_medium', 'path_thumb'] as $k) {
                $f = APP_ROOT . '/' . $r[$k];
                if (is_file($f)) {
                    @unlink($f);
                }
            }
            Database::run('DELETE FROM images WHERE id = ?', [$r['id']]);
        }
        return count($rows);
    }

    /**
     * Downloads a product image from a URL given in an import row.
     * Only http(s), public addresses (no localhost / private networks), images up to 20 MB.
     */
    public static function downloadImage(string $url): string
    {
        $parts = parse_url($url);
        if (!$parts || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            throw new RuntimeException("Not a valid image URL: $url");
        }
        $ips = gethostbynamel($parts['host']) ?: [];
        if (!$ips) {
            throw new RuntimeException("Unknown host in $url");
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException("Image URL points to a private address: $url");
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        $fh = fopen($tmp, 'wb');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_RESOLVE => [$parts['host'] . ':' . ($parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80)) . ':' . $ips[0]],
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => fn($c, $dlTotal, $dl) => $dl > 20 * 1024 * 1024 ? 1 : 0,
            CURLOPT_USERAGENT => 'OrionSnowCatalogue/1.0 (image import)',
        ]);
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fh);
        if (!$ok || $code !== 200 || !@getimagesize($tmp)) {
            @unlink($tmp);
            throw new RuntimeException("Could not download image $url" . ($err ? " ($err)" : ($code ? " (HTTP $code)" : '')));
        }
        return $tmp;
    }

    // ------------------------------------------------------------------ trash

    public static function trash(array $productIds): int
    {
        if (!$productIds) {
            return 0;
        }
        $in = implode(',', array_map('intval', $productIds));
        return Database::run("UPDATE products SET deleted_at = ?, updated_at = ? WHERE id IN ($in) AND deleted_at IS NULL", [now(), now()])->rowCount();
    }

    public static function restore(array $productIds): int
    {
        if (!$productIds) {
            return 0;
        }
        $in = implode(',', array_map('intval', $productIds));
        return Database::run("UPDATE products SET deleted_at = NULL, updated_at = ? WHERE id IN ($in)", [now()])->rowCount();
    }

    /** Permanently deletes trashed style numbers (and designs / images that are left empty). */
    public static function purge(?array $productIds = null): int
    {
        $where = 'deleted_at IS NOT NULL' . ($productIds !== null ? ' AND id IN (' . implode(',', array_map('intval', $productIds ?: [0])) . ')' : '');
        $designs = array_column(Database::all("SELECT DISTINCT design_id FROM products WHERE $where"), 'design_id');
        $n = Database::run("DELETE FROM products WHERE $where")->rowCount();
        foreach ($designs as $d) {
            self::cleanupDesign((int)$d);
        }
        self::removeUnusedImages();
        return $n;
    }
}
