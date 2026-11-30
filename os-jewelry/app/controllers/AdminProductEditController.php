<?php
/**
 * Shopify / WooCommerce-style product editor (one page per product = design):
 * title, rich-text description, media per variant, variants table (style numbers with carat, option value,
 * gold weights, optional manual prices, visibility), options (metals / karats offered, option name),
 * organisation, SEO, status. Used for both "Add product" and "Edit product".
 */
final class AdminProductEditController
{
    /** Variant (style number) fields edited in the variants table. */
    private const VARIANT_FIELDS = ['style_no', 'carats', 'total_carat', 'x_type', 'mp10', 'mp14', 'mp18', 'price10', 'price14', 'price18'];
    private const NUMERIC = ['carats', 'total_carat', 'mp10', 'mp14', 'mp18', 'price10', 'price14', 'price18'];

    public function create(array $p): void
    {
        Admin::user();
        $blank = ['id' => null, 'title' => '', 'description' => '', 'slug' => '', 'category_id' => (int)Admin::q('cat') ?: null,
                  'seo_title' => '', 'seo_description' => '', 'is_visible' => 1, 'is_featured' => 0, 'sort_order' => 0,
                  'product_group' => '', 'stone' => '', 'side_stone' => '', 'jewellery_type' => '', 'setting' => '',
                  'x_type_name' => '', 'metals' => Pricing::METALS, 'karats' => Pricing::KARATS,
                  'qualities' => array_keys(Pricing::qualities()), 'updated_at' => null];
        $variant = array_fill_keys(self::VARIANT_FIELDS, '') + ['id' => 'new_1', 'is_visible' => 1, 'remove' => 0, 'images' => [], 'thumb' => null];
        self::render($blank, [$variant], []);
    }

    public function store(array $p): void
    {
        Admin::post();
        self::save(null);
    }

    public function edit(array $p): void
    {
        Admin::user();
        $d = self::loadDesign((int)$p['id']);
        self::render($d, self::loadVariants((int)$d['id']), []);
    }

    public function update(array $p): void
    {
        Admin::post();
        self::loadDesign((int)$p['id']);         // 404 when unknown
        self::save((int)$p['id']);
    }

    /** POST admin/styles/{id}/images/copy – give every variant of the product the same images as this one. */
    public function copyImages(array $p): void
    {
        Admin::post();
        $src = Database::one('SELECT id, design_id, style_no FROM products WHERE id = ?', [(int)$p['id']]);
        if (!$src) {
            Router::notFound();
        }
        $images = array_column(Database::all('SELECT image_id, role FROM product_images WHERE product_id = ? ORDER BY position', [$src['id']]), 'role', 'image_id');
        $targets = array_column(Database::all('SELECT id FROM products WHERE design_id = ? AND id <> ? AND deleted_at IS NULL', [$src['design_id'], $src['id']]), 'id');
        Database::transaction(function () use ($images, $targets) {
            foreach ($targets as $t) {
                Database::run('DELETE FROM product_images WHERE product_id = ?', [$t]);
                $pos = 0;
                foreach ($images as $imageId => $role) {
                    Database::insert('product_images', ['product_id' => $t, 'image_id' => $imageId, 'position' => ++$pos, 'role' => $role]);
                }
            }
        });
        CatalogWriter::removeUnusedImages();
        Admin::flash('success', "The images of {$src['style_no']} were copied to " . count($targets) . ' other variant(s).');
        redirect(Admin::returnTo('admin/products/' . $src['design_id']), 303);
    }

    // ------------------------------------------------------------------ save

    private static function save(?int $id): void
    {
        [$d, $variants] = self::fromPost($id);
        $errors = self::validate($d, $variants, $id);
        if ($errors) {
            self::render($d, $variants, $errors);
            return;
        }
        $oldPath = $id ? Redirects::designPath($id) : null;

        $id = Database::transaction(function () use ($d, $variants, $id) {
            $collection = self::catalogueCollection((int)$d['category_id'], $id);
            $fields = [
                'title' => $d['title'], 'description' => $d['description'] !== '' ? $d['description'] : null,
                'slug' => $d['slug'], 'category_id' => (int)$d['category_id'],
                'seo_title' => $d['seo_title'] ?: null, 'seo_description' => $d['seo_description'] ?: null,
                'is_visible' => $d['is_visible'], 'is_featured' => $d['is_featured'], 'sort_order' => (int)$d['sort_order'],
                'product_group' => $d['product_group'], 'stone' => $d['stone'], 'side_stone' => $d['side_stone'] ?: null,
                // all offered = NULL (so new metals / karats would be included automatically)
                'metals' => count($d['metals']) === count(Pricing::METALS) ? null : implode(',', $d['metals']),
                'karats' => count($d['karats']) === count(Pricing::KARATS) ? null : implode(',', $d['karats']),
                'qualities' => !array_diff(array_keys(Pricing::qualities()), $d['qualities']) ? null : implode(',', $d['qualities']),
                'updated_at' => now(),
            ];
            if ($id) {
                $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($fields)));
                Database::run("UPDATE designs SET $sets WHERE id = :id", $fields + ['id' => $id]);
            } else {
                $fields['sort_order'] = $fields['sort_order'] ?: (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM designs');
                $id = Database::insert('designs', $fields + ['created_at' => now()]);
            }
            // product-level values that every variant shares
            $shared = ['jewellery_type' => $d['jewellery_type'] ?: null, 'setting' => $d['setting'] ?: null, 'stone' => $d['stone'],
                       'side_stone' => $d['side_stone'] ?: null, 'x_type_name' => $d['x_type_name'] ?: null, 'collection' => $collection];
            $trash = [];
            foreach ($variants as $v) {
                $isNew = strpos((string)$v['id'], 'new_') === 0;
                if ($v['remove']) {
                    if (!$isNew) {
                        $trash[] = (int)$v['id'];
                    }
                    continue;
                }
                $row = $shared;
                foreach (self::VARIANT_FIELDS as $f) {
                    $row[$f] = $v[$f] === '' ? null : $v[$f];
                }
                $row['x_type'] = $row['x_type'] !== null ? mb_strtoupper($row['x_type']) : null;
                $row['is_visible'] = $v['is_visible'] ? 1 : 0;
                if ($isNew) {
                    Database::insert('products', $row + ['design_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
                } else {
                    $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($row)));
                    Database::run("UPDATE products SET $sets, updated_at = :u WHERE id = :id AND design_id = :d", $row + ['u' => now(), 'id' => (int)$v['id'], 'd' => $id]);
                }
            }
            CatalogWriter::trash($trash);
            return $id;
        });

        $newPath = Redirects::designPath($id);
        if ($oldPath && $newPath && $oldPath !== $newPath) {
            Redirects::record($oldPath, $newPath);
            Admin::flash('info', 'The address changed – the old address now redirects to the new one.');
        }
        Admin::flash('success', $oldPath === null ? 'Product created. You can add images now.' : 'Product saved.');
        redirect('admin/products/' . $id, 303);
    }

    /** Reads the editor form. */
    private static function fromPost(?int $id): array
    {
        $in = fn($k, $max = 500) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
        $up = fn($k) => mb_strtoupper(preg_replace('/\s+/', ' ', $in($k, 120)));
        $title = $in('title', 200);
        $d = [
            'id' => $id, 'title' => $title, 'description' => Html::clean((string)($_POST['description'] ?? '')),
            'slug' => slugify($in('slug', 200)), 'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
            'seo_title' => $in('seo_title', 200), 'seo_description' => $in('seo_description', 320),
            'is_visible' => ($_POST['status'] ?? 'active') === 'active' ? 1 : 0, 'is_featured' => empty($_POST['is_featured']) ? 0 : 1,
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'product_group' => mb_strtoupper(preg_replace('/[^A-Za-z0-9\-]+/', '-', $in('product_group', 120))),
            'stone' => $up('stone'), 'side_stone' => $up('side_stone'), 'jewellery_type' => $up('jewellery_type'), 'setting' => $up('setting'),
            'x_type_name' => $in('x_type_name', 60),
            'metals' => array_values(array_intersect(Pricing::METALS, (array)($_POST['metals'] ?? []))),
            'karats' => array_values(array_intersect(Pricing::KARATS, (array)($_POST['karats'] ?? []))),
            'qualities' => array_values(array_intersect(array_keys(Pricing::qualities()), array_map('intval', (array)($_POST['qualities'] ?? [])))),
            'updated_at' => null,
        ];
        $d['product_group'] = trim($d['product_group'], '-');
        if ($d['product_group'] === '' && $title !== '') {
            $d['product_group'] = mb_strtoupper(slugify($title));
        }
        if ($d['slug'] === '' && $title !== '') {
            $first = '';
            foreach ((array)($_POST['variants'] ?? []) as $v) {
                if (empty($v['remove']) && trim((string)($v['style_no'] ?? '')) !== '') {
                    $first = '-' . strtolower(trim($v['style_no']));
                    break;
                }
            }
            $d['slug'] = slugify($title) . $first;
        }
        $variants = [];
        foreach ((array)($_POST['variants'] ?? []) as $key => $v) {
            if (!is_array($v)) {
                continue;
            }
            $row = ['id' => (string)$key, 'is_visible' => empty($v['is_visible']) ? 0 : 1, 'remove' => empty($v['remove']) ? 0 : 1, 'images' => [], 'thumb' => null];
            foreach (self::VARIANT_FIELDS as $f) {
                $val = trim((string)($v[$f] ?? ''));
                $row[$f] = in_array($f, self::NUMERIC, true) ? str_replace(',', '.', $val) : ($f === 'style_no' ? mb_strtoupper($val) : $val);
            }
            $isNew = strpos((string)$key, 'new_') === 0;
            if ($isNew && $row['style_no'] === '' && $row['carats'] === '' && $row['mp18'] === '') {
                continue;                                  // empty "add variant" row
            }
            $variants[] = $row;
        }
        // keep the images for re-display after an error
        if ($id) {
            $loaded = [];
            foreach (self::loadVariants($id) as $lv) {
                $loaded[$lv['id']] = $lv;
            }
            foreach ($variants as &$v) {
                if (isset($loaded[$v['id']])) {
                    $v['images'] = $loaded[$v['id']]['images'];
                    $v['thumb'] = $loaded[$v['id']]['thumb'];
                }
            }
            unset($v);
        }
        return [$d, $variants];
    }

    private static function validate(array $d, array $variants, ?int $id): array
    {
        $e = [];
        if ($d['title'] === '') {
            $e[] = 'Title is required.';
        }
        if ($d['slug'] === '' || in_array($d['slug'], ['all', 'new'], true)) {
            $e[] = 'Enter a valid URL handle.';
        } elseif (Database::value('SELECT 1 FROM designs WHERE slug = ? AND id IS NOT ?', [$d['slug'], $id])) {
            $e[] = 'Another product already uses this URL handle.';
        }
        if (!$d['category_id'] || !Database::value('SELECT 1 FROM categories WHERE id = ? AND parent_id IS NOT NULL', [$d['category_id']])) {
            $e[] = 'Choose a collection under Product organisation.';
        }
        if ($d['product_group'] === '') {
            $e[] = 'Product group is required.';
        }
        if ($d['stone'] === '') {
            $e[] = 'Centre stone is required.';
        }
        if ($d['product_group'] !== '' && Database::value('SELECT 1 FROM designs WHERE product_group = ? AND stone IS ? AND side_stone IS ? AND id IS NOT ?',
                [$d['product_group'], $d['stone'], $d['side_stone'] ?: null, $id])) {
            $e[] = 'Another product already has this product group + centre stone + side stone. Change one of them (or add the variants to that product instead).';
        }
        if (!$d['metals']) {
            $e[] = 'Offer at least one metal colour.';
        }
        if (!$d['karats']) {
            $e[] = 'Offer at least one karat.';
        }
        if (!$d['qualities']) {
            $e[] = 'Offer at least one diamond quality.';
        }
        $live = array_filter($variants, fn($v) => !$v['remove']);
        if (!$live) {
            $e[] = 'A product needs at least one variant.';
        }
        $seen = [];
        foreach ($live as $v) {
            $label = $v['style_no'] !== '' ? $v['style_no'] : 'a new variant';
            if (!preg_match('/^[A-Z0-9][A-Z0-9\-\/]{1,40}$/', $v['style_no'])) {
                $e[] = "Style number is missing or invalid for $label.";
            } elseif (isset($seen[$v['style_no']])) {
                $e[] = "Style number {$v['style_no']} is used twice.";
            } elseif (Database::value('SELECT 1 FROM products WHERE style_no = ? AND id IS NOT ?', [$v['style_no'], strpos($v['id'], 'new_') === 0 ? null : (int)$v['id']])) {
                $e[] = "Style number {$v['style_no']} already exists in another product (or in the trash).";
            }
            $seen[$v['style_no']] = true;
            foreach (self::NUMERIC as $f) {
                if ($v[$f] !== '' && (!is_numeric($v[$f]) || (float)$v[$f] < 0)) {
                    $e[] = "$label: " . strtoupper(str_replace(['mp', 'price', '_'], ['gold ', 'price ', ' '], $f)) . ' must be a number of 0 or more.';
                }
            }
            if ($v['carats'] === '') {
                $e[] = "$label: carat is required.";
            }
            foreach ($d['karats'] as $k) {
                $n = substr($k, 0, 2);
                if ($v['mp' . $n] === '' && $v['price' . $n] === '') {
                    $e[] = "$label: enter the $k gold weight (or a manual $k price).";
                }
            }
        }
        return array_values(array_unique($e));
    }

    /** A catalogue collection (products.collection) that maps to the chosen website collection. */
    private static function catalogueCollection(int $categoryId, ?int $designId): string
    {
        if ($designId) {
            $current = Database::value('SELECT p.collection FROM products p JOIN collections k ON k.name = p.collection
                                        WHERE p.design_id = ? AND k.category_id = ? LIMIT 1', [$designId, $categoryId]);
            if ($current) {
                return (string)$current;
            }
        }
        $name = Database::value('SELECT name FROM collections WHERE category_id = ? ORDER BY name LIMIT 1', [$categoryId]);
        if ($name) {
            return (string)$name;
        }
        $name = mb_strtoupper((string)Database::value('SELECT name FROM categories WHERE id = ?', [$categoryId]));
        Database::run('INSERT INTO collections (name, category_id) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET category_id = excluded.category_id', [$name, $categoryId]);
        return $name;
    }

    // ------------------------------------------------------------------ load & render

    private static function loadDesign(int $id): array
    {
        $d = Database::one('SELECT d.*, s.slug AS sub_slug, t.slug AS top_slug FROM designs d LEFT JOIN categories s ON s.id = d.category_id
                            LEFT JOIN categories t ON t.id = s.parent_id WHERE d.id = ?', [$id]);
        if (!$d) {
            Router::notFound();
        }
        $first = Database::one('SELECT p.jewellery_type, p.setting, p.x_type_name FROM products p WHERE p.design_id = ? AND p.deleted_at IS NULL ORDER BY ' . ProductPage::DEFAULT_ORDER . ' LIMIT 1', [$id]) ?: [];
        $offer = ProductPage::offer($d);
        return array_merge($d, [
            'jewellery_type' => $first['jewellery_type'] ?? '', 'setting' => $first['setting'] ?? '', 'x_type_name' => $first['x_type_name'] ?? '',
            'metals' => $offer['metals'], 'karats' => $offer['karats'], 'qualities' => array_column($offer['qualities'], 'id'),
        ]);
    }

    private static function loadVariants(int $designId): array
    {
        $rows = Database::all('SELECT p.* FROM products p WHERE p.design_id = ? AND p.deleted_at IS NULL ORDER BY ' . ProductPage::DEFAULT_ORDER, [$designId]);
        $images = [];
        if ($rows) {
            $ids = implode(',', array_map('intval', array_column($rows, 'id')));
            foreach (Database::all("SELECT pi.product_id, pi.position, i.id, i.path_thumb, i.path_medium, i.path_large, i.tone
                                    FROM product_images pi JOIN images i ON i.id = pi.image_id WHERE pi.product_id IN ($ids) ORDER BY pi.product_id, pi.position") as $im) {
                $images[$im['product_id']][] = $im;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $v = ['id' => (string)$r['id'], 'is_visible' => (int)$r['is_visible'], 'remove' => 0, 'images' => $images[$r['id']] ?? []];
            foreach (self::VARIANT_FIELDS as $f) {
                $v[$f] = $r[$f] === null ? '' : (in_array($f, self::NUMERIC, true) ? (string)($r[$f] + 0) : (string)$r[$f]);
            }
            $v['thumb'] = $v['images'][0]['path_thumb'] ?? null;
            $out[] = $v;
        }
        return $out;
    }

    private static function render(array $d, array $variants, array $errors): void
    {
        $isNew = empty($d['id']);
        $stats = null;
        if (!$isNew) {
            $pids = array_filter(array_map(fn($v) => strpos($v['id'], 'new_') === 0 ? null : (int)$v['id'], $variants));
            $in = $pids ? implode(',', $pids) : '0';
            $stats = Database::one("SELECT COUNT(DISTINCT i.enquiry_id) AS enquiries, COALESCE(SUM(i.quantity), 0) AS pieces, MAX(e.created_at) AS last
                                    FROM enquiry_items i JOIN enquiries e ON e.id = i.enquiry_id WHERE i.product_id IN ($in)");
        }
        $path = !$isNew ? Redirects::designPath((int)$d['id']) : null;
        $actions = $path ? '<a class="adm-btn" href="' . e(url($path)) . '" target="_blank" rel="noopener">' . icon('external', 15) . ' View on website</a>' : '';
        $distinct = fn($col) => array_column(Database::all("SELECT DISTINCT $col AS v FROM products WHERE $col IS NOT NULL AND $col <> '' ORDER BY v"), 'v');
        Admin::render('product-edit', [
            'title' => $isNew ? 'Add product' : ($d['title'] ?: 'Product'), 'active' => 'products',
            'crumbs' => [['Products', 'admin/products']], 'actions' => $actions,
            'd' => $d, 'variants' => $variants, 'errors' => $errors, 'isNew' => $isNew, 'stats' => $stats, 'path' => $path,
            'tree' => AdminProductController::categoryOptions(),
            'lists' => [
                'product_group' => array_column(Database::all('SELECT DISTINCT product_group AS v FROM designs ORDER BY v'), 'v'),
                'stone' => $distinct('stone'), 'jewellery_type' => $distinct('jewellery_type'), 'setting' => $distinct('setting'),
                'x_type' => $distinct('x_type'), 'x_type_name' => array_values(array_unique(array_merge(['Style Type', 'Earring Back', 'Length', 'Size'], $distinct('x_type_name')))),
            ],
        ]);
    }
}
