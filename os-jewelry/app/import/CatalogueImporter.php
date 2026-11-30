<?php
/**
 * First import: catalogue spreadsheet (database/colorq-database.xlsx) + extracted product images
 * (products/<CATEGORY>/…) → categories, collections, designs, products, images.
 *
 * Re-running is safe: categories / designs / products are matched by slug / key / style number
 * and updated; images are de-duplicated by content hash.
 */
final class CatalogueImporter
{
    /** Top-level categories → catalogue collections → sub-category names (plan §4). */
    public const TREE = [
        'Earrings' => [
            'DIAMOND GOLD STUD'            => 'Diamond Gold Studs',
            'DIAMOND GOLD STUD - LIGHT WT' => 'Light Weight Diamond Studs',
            'EXCLUSIVE SOLITAIRE STUD'     => 'Exclusive Solitaire Studs',
            'MICKEY STUD'                  => 'Mickey Studs',
            'LONG DANGLER EARRINGS'        => 'Long Dangler Earrings',
            'ROUND HOOPS - HALF DIAMOND'   => 'Half Diamond Hoops',
            'ROUND HOOPS - FULL DIAMOND'   => 'Full Diamond Hoops',
            'SOLITAIRE + DIAMOND BALI'     => 'Solitaire & Diamond Bali',
            'THREE STONE BALI'             => 'Three Stone Bali',
            'FIVE STONE BALI'              => 'Five Stone Bali',
            'SEVEN STONE BALI'             => 'Seven Stone Bali',
        ],
        'Pendants' => [
            'MICKEY PENDANT'        => 'Mickey Pendants',
            'THREE DIAMOND PENDANT' => 'Three Diamond Pendants',
            'FIVE STONE PENDANT'    => 'Five Stone Pendants',
            'TOI ET MOI PENDANT'    => 'Toi et Moi Pendants',
        ],
        'Rings' => [
            'CLASSIC SOLITAIRE RING'           => 'Classic Solitaire Rings',
            'HIDDEN HALO SOLITAIRE RING'       => 'Hidden Halo Solitaire Rings',
            'SOLITAIRE HALO RING'              => 'Solitaire Halo Rings',
            'SOLITAIRE RING WITH SIDE DIAMOND' => 'Solitaire Rings with Side Diamonds',
            'SOLITAIRE DESIGNER RING'          => 'Solitaire Designer Rings',
            'SOLITAIRE LOVE RING'              => 'Solitaire Love Rings',
            'SOLITAIRE SPIRAL RING'            => 'Solitaire Spiral Rings',
            'THREE STONE RING'                 => 'Three Stone Rings',
            'THREE STONE RING (CENTRE + SIDE)' => 'Three Stone Rings – Centre & Side',
            'FIVE STONE RING'                  => 'Five Stone Rings',
            'TOI ET MOI RING'                  => 'Toi et Moi Rings',
        ],
        'Wedding & Bands' => [
            'ETERNITY BAND'           => 'Eternity Bands',
            'ONE-THIRD ETERNITY BAND' => 'One-Third Eternity Bands',
            'HALF ETERNITY BAND'      => 'Half Eternity Bands',
            'BRIDAL RING SET'         => 'Bridal Ring Sets',
        ],
        'Bracelets' => ['TENNIS BRACELET' => 'Tennis Bracelets'],
        'Necklaces' => ['TENNIS NECKLACE' => 'Tennis Necklaces'],
    ];

    /** Product noun per collection, used to build design titles. */
    private const NOUN = [
        'DIAMOND GOLD STUD'                => 'Diamond Stud Earrings',
        'DIAMOND GOLD STUD - LIGHT WT'     => 'Light Weight Diamond Stud Earrings',
        'EXCLUSIVE SOLITAIRE STUD'         => 'Exclusive Cluster Stud Earrings',
        'MICKEY STUD'                      => 'Mickey Drop Stud Earrings',
        'LONG DANGLER EARRINGS'            => 'Long Diamond Dangler Earrings',
        'ROUND HOOPS - HALF DIAMOND'       => 'Half Diamond Hoop Earrings',
        'ROUND HOOPS - FULL DIAMOND'       => 'Full Diamond Hoop Earrings',
        'SOLITAIRE + DIAMOND BALI'         => 'Solitaire & Diamond Bali Earrings',
        'THREE STONE BALI'                 => 'Three Stone Bali Earrings',
        'FIVE STONE BALI'                  => 'Five Stone Bali Earrings',
        'SEVEN STONE BALI'                 => 'Seven Stone Bali Earrings',
        'MICKEY PENDANT'                   => 'Mickey Drop Pendant',
        'THREE DIAMOND PENDANT'            => 'Three Diamond Pendant',
        'FIVE STONE PENDANT'               => 'Five Stone Pendant',
        'TOI ET MOI PENDANT'               => 'Toi et Moi Pendant',
        'CLASSIC SOLITAIRE RING'           => 'Classic Solitaire Ring',
        'HIDDEN HALO SOLITAIRE RING'       => 'Hidden Halo Solitaire Ring',
        'SOLITAIRE HALO RING'              => 'Solitaire Halo Ring',
        'SOLITAIRE RING WITH SIDE DIAMOND' => 'Solitaire Ring with Side Diamonds',
        'SOLITAIRE DESIGNER RING'          => 'Solitaire Designer Ring',
        'SOLITAIRE LOVE RING'              => 'Solitaire Love Ring',
        'SOLITAIRE SPIRAL RING'            => 'Solitaire Spiral Ring',
        'THREE STONE RING'                 => 'Three Stone Ring',
        'THREE STONE RING (CENTRE + SIDE)' => 'Three Stone Ring',
        'FIVE STONE RING'                  => 'Five Stone Ring',
        'TOI ET MOI RING'                  => 'Toi et Moi Ring',
        'ETERNITY BAND'                    => 'Eternity Band',
        'ONE-THIRD ETERNITY BAND'          => 'One-Third Eternity Band',
        'HALF ETERNITY BAND'               => 'Half Eternity Band',
        'BRIDAL RING SET'                  => 'Bridal Ring Set',
        'TENNIS BRACELET'                  => 'Diamond Tennis Bracelet',
        'TENNIS NECKLACE'                  => 'Diamond Tennis Necklace',
    ];

    /** Collections whose two stones are shown as "A & B" (two-stone designs). */
    private const TWO_STONE = ['MICKEY STUD', 'MICKEY PENDANT', 'TOI ET MOI PENDANT', 'TOI ET MOI RING'];

    private array $stats = [];
    private $out;

    public function __construct(?callable $out = null)
    {
        $this->out = $out ?? function (string $msg) {};
    }

    public function run(string $xlsxPath, string $imagesDir, bool $withImages = true): array
    {
        $this->stats = ['rows' => 0, 'categories' => 0, 'designs' => 0, 'products_new' => 0,
                        'products_updated' => 0, 'images' => 0, 'image_links' => 0, 'missing_images' => []];
        $rows = XlsxReader::rows($xlsxPath);
        $this->stats['rows'] = count($rows);
        ($this->out)('Spreadsheet rows: ' . count($rows));

        $runId = Database::insert('import_runs', ['source' => basename($xlsxPath), 'started_at' => now()]);

        Database::transaction(function () use ($rows) {
            $collectionCat = $this->importCategories();
            $this->importDesignsAndProducts($rows, $collectionCat);
        });
        ($this->out)("Categories: {$this->stats['categories']}, designs: {$this->stats['designs']}, "
            . "products new: {$this->stats['products_new']}, updated: {$this->stats['products_updated']}");

        if ($withImages) {
            Database::transaction(function () use ($imagesDir) {
                $this->importImages($imagesDir);
                $this->assignCategoryImages();
            });
        }

        Database::run('UPDATE import_runs SET finished_at = ?, stats_json = ? WHERE id = ?',
            [now(), json_encode($this->stats), $runId]);
        return $this->stats;
    }

    /** Create / update the category tree and collection mapping. Returns collection name → category id. */
    private function importCategories(): array
    {
        $map = [];
        $topOrder = 0;
        foreach (self::TREE as $topName => $collections) {
            $topId = $this->upsertCategory($topName, null, ++$topOrder);
            $subOrder = 0;
            foreach ($collections as $collection => $subName) {
                $subId = $this->upsertCategory($subName, $topId, ++$subOrder);
                Database::run('INSERT INTO collections (name, category_id) VALUES (?, ?)
                               ON CONFLICT(name) DO UPDATE SET category_id = excluded.category_id', [$collection, $subId]);
                $map[$collection] = $subId;
            }
        }
        return $map;
    }

    private function upsertCategory(string $name, ?int $parentId, int $order): int
    {
        $slug = slugify($name);
        $id = Database::value('SELECT id FROM categories WHERE slug = ?', [$slug]);
        if ($id) {
            return (int)$id;   // keep admin edits (name, order, visibility) on re-import
        }
        $this->stats['categories']++;
        return Database::insert('categories', [
            'parent_id' => $parentId, 'name' => $name, 'slug' => $slug, 'sort_order' => $order,
            'is_visible' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function importDesignsAndProducts(array $rows, array $collectionCat): void
    {
        $designIds = [];
        $order = 0;
        foreach ($rows as $r) {
            $style = trim((string)$r['STYLE NO']);
            $collection = (string)$r['COLLECTION'];
            if ($style === '' || !isset($collectionCat[$collection])) {
                throw new RuntimeException("Row without style number or with unknown collection: $style / $collection");
            }
            $key = $r['PRODUCT GROUP'] . '|' . ($r['STONE'] ?? '') . '|' . ($r['SIDE STONE'] ?? '');
            if (!isset($designIds[$key])) {
                $designIds[$key] = $this->upsertDesign($r, $collectionCat[$collection], ++$order);
            }
            $data = [
                'design_id'      => $designIds[$key],
                'jewellery_type' => $r['JEWELLERY TYPE'],
                'setting'        => $r['SETTING'],
                'stone'          => $r['STONE'],
                'side_stone'     => $r['SIDE STONE'],
                'x_type'         => $r['X TYPE'],
                'x_type_name'    => $r['X TYPE NAME'],
                'carats'         => $r['CARATS'],
                'total_carat'    => $r['TOTAL CARAT'],
                'mp10'           => $r['MP-10'],
                'mp14'           => $r['MP-14'],
                'mp18'           => $r['MP-18'],
                'collection'     => $collection,
                'title'          => $r['PRODUCT TITLE'],
                'video_url'      => $r['VIDEO URL'],
            ];
            $existing = Database::value('SELECT id FROM products WHERE style_no = ?', [$style]);
            if ($existing) {
                $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
                Database::run("UPDATE products SET $sets, updated_at = :updated_at WHERE id = :id",
                    $data + ['updated_at' => now(), 'id' => $existing]);
                $this->stats['products_updated']++;
            } else {
                Database::insert('products', $data + ['style_no' => $style, 'is_visible' => 1,
                    'created_at' => now(), 'updated_at' => now()]);
                $this->stats['products_new']++;
            }
        }
    }

    private function upsertDesign(array $r, int $categoryId, int $order): int
    {
        $id = Database::value('SELECT id FROM designs WHERE product_group = ? AND stone IS ? AND side_stone IS ?',
            [$r['PRODUCT GROUP'], $r['STONE'], $r['SIDE STONE']]);
        if ($id) {
            Database::run('UPDATE designs SET category_id = ?, updated_at = ? WHERE id = ?', [$categoryId, now(), $id]);
            return (int)$id;
        }
        $title = self::designTitle($r);
        $slug = slugify($title) . '-' . strtolower((string)$r['STYLE NO']);
        $this->stats['designs']++;
        return Database::insert('designs', [
            'category_id' => $categoryId, 'product_group' => $r['PRODUCT GROUP'],
            'stone' => $r['STONE'], 'side_stone' => $r['SIDE STONE'],
            'title' => $title, 'slug' => $slug, 'sort_order' => $order, 'is_visible' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** e.g. "Emerald Cut Bezel Set Three Stone Ring with Heart Side Stones". */
    public static function designTitle(array $r): string
    {
        $collection = (string)$r['COLLECTION'];
        $noun = self::NOUN[$collection] ?? title_case($collection);
        $stone = (string)($r['STONE'] ?? '');
        $side = (string)($r['SIDE STONE'] ?? '');
        $group = (string)$r['PRODUCT GROUP'];

        if ($stone === 'MIXED') {
            $prefix = $collection === 'TENNIS BRACELET' ? 'Fancy ' : '';
            return $prefix . $noun . ' ' . $r['STYLE NO'];
        }
        $setting = '';
        if (preg_match('/-(PRONG|BEZEL)(-|$)/', $group, $m)) {
            $setting = ($m[1] === 'BEZEL' ? 'Bezel Set ' : 'Prong Set ');
        }
        if (in_array($collection, self::TWO_STONE, true) && $side !== '') {
            return title_case($stone) . ' & ' . title_case($side) . ' ' . $setting . $noun;
        }
        $title = title_case($stone) . ' Cut ' . $setting . $noun;
        if ($side !== '') {
            $title .= ' with ' . title_case($side) . ' Side Stones';
        }
        return $title;
    }

    /** Link the extracted images in products/ to the products (positions follow the file names 1-…, 2-…). */
    private function importImages(string $dir): void
    {
        $byStyle = [];      // style no => [files]
        $dgs = [];          // "setting|shape|closure" => [files] (DIAMOND GOLD STUD layout)
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (strtolower($file->getExtension()) !== 'png') {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen(rtrim($dir, '/\\')) + 1));
            $parts = explode('/', $rel);
            if ($parts[0] === 'DIAMOND GOLD STUD' && count($parts) === 5) {
                $dgs[strtolower("$parts[1]|$parts[2]|$parts[3]")][] = $file->getPathname();
            } else {
                $byStyle[$parts[count($parts) - 2]][] = $file->getPathname();
            }
        }

        $products = Database::all('SELECT id, style_no, collection, setting, stone, x_type FROM products');
        $count = count($products);
        $n = 0;
        foreach ($products as $p) {
            $n++;
            $files = $byStyle[$p['style_no']] ?? null;
            if ($files === null && strpos((string)$p['collection'], 'DIAMOND GOLD STUD') === 0) {
                $settingFolder = $p['collection'] === 'DIAMOND GOLD STUD - LIGHT WT'
                    ? 'Prong Setting (Light wt)' : title_case($p['setting']) . ' Setting';
                $files = $dgs[strtolower($settingFolder . '|' . title_case($p['stone']) . '|' . title_case($p['x_type']))] ?? null;
            }
            if (!$files) {
                $this->stats['missing_images'][] = $p['style_no'];
                continue;
            }
            sort($files, SORT_NATURAL);
            Database::run('DELETE FROM product_images WHERE product_id = ?', [$p['id']]);
            foreach (array_values($files) as $i => $path) {
                $before = (int)Database::value('SELECT COUNT(*) FROM images');
                $imageId = ImageProcessor::import($path, basename($path));
                if ((int)Database::value('SELECT COUNT(*) FROM images') > $before) {
                    $this->stats['images']++;
                }
                $role = preg_replace(['/^\d+-/', '/\.png$/i'], '', basename($path));
                Database::insert('product_images', ['product_id' => $p['id'], 'image_id' => $imageId,
                    'position' => $i + 1, 'role' => $role]);
                $this->stats['image_links']++;
            }
            if ($n % 100 === 0) {
                ($this->out)("  images: $n / $count products, {$this->stats['images']} unique images");
            }
        }
        ($this->out)("Images: {$this->stats['images']} unique, {$this->stats['image_links']} links, "
            . count($this->stats['missing_images']) . ' products without images');
    }

    /** Category tiles: sub-category = main image of its first design; top category = its first sub-category's image. */
    private function assignCategoryImages(): void
    {
        $subs = Database::all('SELECT id, parent_id FROM categories WHERE parent_id IS NOT NULL ORDER BY parent_id, sort_order');
        foreach ($subs as $c) {
            $img = Database::value(
                'SELECT pi.image_id FROM designs d JOIN products p ON p.design_id = d.id
                 JOIN product_images pi ON pi.product_id = p.id AND pi.position = 1
                 WHERE d.category_id = ? ORDER BY d.sort_order, p.id LIMIT 1', [$c['id']]);
            if ($img) {
                Database::run('UPDATE categories SET image_id = COALESCE(image_id, ?) WHERE id = ?', [$img, $c['id']]);
            }
        }
        foreach (Database::all('SELECT id FROM categories WHERE parent_id IS NULL') as $top) {
            $img = Database::value('SELECT image_id FROM categories WHERE parent_id = ? AND image_id IS NOT NULL
                                    ORDER BY sort_order LIMIT 1', [$top['id']]);
            if ($img) {
                Database::run('UPDATE categories SET image_id = COALESCE(image_id, ?) WHERE id = ?', [$img, $top['id']]);
            }
        }
    }
}
