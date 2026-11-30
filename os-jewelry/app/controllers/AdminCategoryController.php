<?php
/**
 * Admin categories: two-level tree (category → collection/sub-category), order, visibility, images, texts, SEO,
 * and the mapping of catalogue collections (spreadsheet COLLECTION column) to sub-categories.
 */
final class AdminCategoryController
{
    public function index(array $p): void
    {
        Admin::user();
        $count = 'SELECT COUNT(*) FROM designs d WHERE d.category_id = c.id AND EXISTS (SELECT 1 FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL)';
        $tops = Database::all("SELECT c.*, i.path_thumb FROM categories c LEFT JOIN images i ON i.id = c.image_id WHERE c.parent_id IS NULL ORDER BY c.sort_order, c.name");
        foreach ($tops as &$t) {
            $t['subs'] = Database::all("SELECT c.*, i.path_thumb, ($count) AS designs,
                                               (SELECT GROUP_CONCAT(name, ', ') FROM collections k WHERE k.category_id = c.id) AS collections
                                        FROM categories c LEFT JOIN images i ON i.id = c.image_id WHERE c.parent_id = ? ORDER BY c.sort_order, c.name", [$t['id']]);
            $t['designs'] = array_sum(array_column($t['subs'], 'designs'));
        }
        unset($t);
        $add = '<a class="adm-btn adm-btn--primary" href="' . e(url('admin/categories/new')) . '">' . icon('plus', 15) . ' Add category</a>';
        Admin::render('categories', [
            'title' => 'Categories', 'active' => 'categories', 'actions' => $add, 'tops' => $tops,
            'collections' => Database::all('SELECT k.*, (SELECT COUNT(*) FROM products p WHERE p.collection = k.name AND p.deleted_at IS NULL) AS styles FROM collections k ORDER BY k.name'),
            'tree' => AdminProductController::categoryOptions(),
        ]);
    }

    public function create(array $p): void
    {
        Admin::user();
        $parent = (int)Admin::q('parent');
        self::form(['id' => null, 'parent_id' => $parent ?: null, 'name' => '', 'slug' => '', 'description' => '', 'is_visible' => 1,
                    'seo_title' => '', 'seo_description' => '', 'image_id' => null, 'path_medium' => null], []);
    }

    public function store(array $p): void
    {
        Admin::post();
        [$data, $errors] = self::validate(null);
        if ($errors) {
            self::form($data + ['id' => null, 'image_id' => null, 'path_medium' => null], $errors);
            return;
        }
        $data['sort_order'] = (int)Database::value('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories WHERE parent_id IS ?', [$data['parent_id']]);
        $id = Database::insert('categories', $data + ['created_at' => now(), 'updated_at' => now()]);
        self::handleImage($id);
        Admin::flash('success', "\"{$data['name']}\" created.");
        redirect('admin/categories/' . $id, 303);
    }

    public function edit(array $p): void
    {
        Admin::user();
        self::form(self::find((int)$p['id']), []);
    }

    public function update(array $p): void
    {
        Admin::post();
        $c = self::find((int)$p['id']);
        [$data, $errors] = self::validate($c);
        if ($errors) {
            self::form($data + ['id' => $c['id'], 'image_id' => $c['image_id'], 'path_medium' => $c['path_medium']], $errors);
            return;
        }
        $oldPath = Redirects::categoryPath((int)$c['id']);
        $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        Database::run("UPDATE categories SET $sets, updated_at = :updated_at WHERE id = :id", $data + ['updated_at' => now(), 'id' => $c['id']]);
        $newPath = Redirects::categoryPath((int)$c['id']);
        if ($oldPath && $newPath && $oldPath !== $newPath) {
            Redirects::record($oldPath, $newPath);      // prefix: every product address below it follows too
        }
        if (!empty($_POST['remove_image'])) {
            Database::run('UPDATE categories SET image_id = NULL WHERE id = ?', [$c['id']]);
            CatalogWriter::removeUnusedImages();
        }
        self::handleImage((int)$c['id']);
        Admin::flash('success', "\"{$data['name']}\" saved.");
        redirect('admin/categories/' . $c['id'], 303);
    }

    public function move(array $p): void
    {
        Admin::post();
        $c = self::find((int)$p['id']);
        $siblings = array_map('intval', array_column(Database::all('SELECT id FROM categories WHERE parent_id IS ? ORDER BY sort_order, name', [$c['parent_id']]), 'id'));
        $i = array_search((int)$c['id'], $siblings, true);
        $j = ($_POST['dir'] ?? '') === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($siblings[$j])) {
            [$siblings[$i], $siblings[$j]] = [$siblings[$j], $siblings[$i]];
            Database::transaction(function () use ($siblings) {
                foreach ($siblings as $pos => $id) {
                    Database::run('UPDATE categories SET sort_order = ? WHERE id = ?', [$pos + 1, $id]);
                }
            });
        }
        redirect('admin/categories#cat-' . $c['id'], 303);
    }

    public function toggle(array $p): void
    {
        Admin::post();
        $c = self::find((int)$p['id']);
        Database::run('UPDATE categories SET is_visible = ?, updated_at = ? WHERE id = ?', [$c['is_visible'] ? 0 : 1, now(), $c['id']]);
        Admin::flash('success', "\"{$c['name']}\" is now " . ($c['is_visible'] ? 'hidden' : 'visible') . '.');
        redirect('admin/categories#cat-' . $c['id'], 303);
    }

    public function delete(array $p): void
    {
        Admin::post();
        $c = self::find((int)$p['id']);
        if (Database::value('SELECT 1 FROM categories WHERE parent_id = ?', [$c['id']])) {
            Admin::flash('error', 'This category still has collections. Move or delete them first.');
        } elseif (Database::value('SELECT 1 FROM designs WHERE category_id = ?', [$c['id']])) {
            Admin::flash('error', 'This collection still has products (also in the trash). Move them to another collection first.');
        } else {
            Database::run('UPDATE collections SET category_id = NULL WHERE category_id = ?', [$c['id']]);
            Database::run('DELETE FROM categories WHERE id = ?', [$c['id']]);
            CatalogWriter::removeUnusedImages();
            Admin::flash('success', "\"{$c['name']}\" deleted.");
        }
        redirect('admin/categories', 303);
    }

    /** POST mapping: collections[NAME] = category id, plus an optional new collection. */
    public function collections(array $p): void
    {
        Admin::post();
        $valid = array_map('intval', array_column(Database::all('SELECT id FROM categories WHERE parent_id IS NOT NULL'), 'id'));
        $n = 0;
        foreach ((array)($_POST['collections'] ?? []) as $name => $cat) {
            $cat = (int)$cat;
            Database::run('UPDATE collections SET category_id = ? WHERE name = ?', [in_array($cat, $valid, true) ? $cat : null, (string)$name]);
            // designs follow their collection's category
            if (in_array($cat, $valid, true)) {
                Database::run('UPDATE designs SET category_id = ?, updated_at = ? WHERE category_id IS NOT ? AND id IN (SELECT DISTINCT design_id FROM products WHERE collection = ?)',
                    [$cat, now(), $cat, (string)$name]);
            }
            $n++;
        }
        $new = mb_strtoupper(trim(preg_replace('/\s+/', ' ', (string)($_POST['new_name'] ?? ''))));
        $newCat = (int)($_POST['new_category'] ?? 0);
        if ($new !== '') {
            if (!in_array($newCat, $valid, true)) {
                Admin::flash('error', 'Choose a collection for the new catalogue collection.');
            } elseif (Database::value('SELECT 1 FROM collections WHERE name = ?', [$new])) {
                Admin::flash('error', "\"$new\" already exists.");
            } else {
                Database::insert('collections', ['name' => $new, 'category_id' => $newCat]);
                Admin::flash('success', "\"$new\" added – it can now be used in the COLLECTION column of imports.");
            }
        }
        Admin::flash('success', 'Collection mapping saved.');
        redirect('admin/categories#mapping', 303);
    }

    // ------------------------------------------------------------------ helpers

    private static function validate(?array $current): array
    {
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 120);
        $slug = slugify((string)($_POST['slug'] ?? '')) ?: slugify($name);
        $parent = (int)($_POST['parent_id'] ?? 0) ?: null;
        $data = [
            'parent_id' => $parent, 'name' => $name, 'slug' => $slug,
            'description' => trim((string)($_POST['description'] ?? '')) ?: null,
            'is_visible' => empty($_POST['is_visible']) ? 0 : 1,
            'seo_title' => mb_substr(trim((string)($_POST['seo_title'] ?? '')), 0, 200) ?: null,
            'seo_description' => mb_substr(trim((string)($_POST['seo_description'] ?? '')), 0, 320) ?: null,
        ];
        $errors = [];
        if ($name === '') {
            $errors[] = 'Name is required.';
        }
        if (in_array($slug, ['all', 'new'], true)) {
            $errors[] = "The URL slug \"$slug\" is reserved.";
        }
        if (Database::value('SELECT 1 FROM categories WHERE slug = ? AND id IS NOT ?', [$slug, $current['id'] ?? null])) {
            $errors[] = 'Another category already uses this URL slug.';
        }
        if ($parent !== null) {
            if (!Database::value('SELECT 1 FROM categories WHERE id = ? AND parent_id IS NULL', [$parent])) {
                $errors[] = 'The parent must be a main category.';
            }
            if ($current && Database::value('SELECT 1 FROM categories WHERE parent_id = ?', [$current['id']])) {
                $errors[] = 'This category has collections, so it must stay a main category.';
            }
            if ($current && (int)$current['id'] === $parent) {
                $errors[] = 'A category cannot be its own parent.';
            }
        } elseif ($current && $current['parent_id'] !== null && Database::value('SELECT 1 FROM designs WHERE category_id = ?', [$current['id']])) {
            $errors[] = 'This collection has products; products can only be in a collection, not in a main category.';
        }
        return [$data, $errors];
    }

    private static function handleImage(int $id): void
    {
        $files = Admin::files('image');
        if (!$files) {
            // picked from the media library
            $lib = (int)($_POST['library_image_id'] ?? 0);
            if ($lib && Database::value('SELECT 1 FROM images WHERE id = ?', [$lib])) {
                Database::run('UPDATE categories SET image_id = ? WHERE id = ?', [$lib, $id]);
                CatalogWriter::removeUnusedImages();
            }
            return;
        }
        try {
            $imageId = ImageProcessor::import(Admin::uploadedImage($files[0]), $files[0]['name']);
            Database::run('UPDATE categories SET image_id = ? WHERE id = ?', [$imageId, $id]);
            CatalogWriter::removeUnusedImages();
        } catch (RuntimeException $e) {
            Admin::flash('error', $e->getMessage());
        }
    }

    private static function form(array $c, array $errors): void
    {
        $tops = Database::all('SELECT id, name FROM categories WHERE parent_id IS NULL AND id IS NOT ? ORDER BY sort_order, name', [$c['id']]);
        $title = $c['id'] ? $c['name'] : 'New category';
        $view = '';
        if ($c['id']) {
            $parent = $c['parent_id'] ? Database::one('SELECT slug FROM categories WHERE id = ?', [$c['parent_id']]) : null;
            $view = '<a class="adm-btn" href="' . e(url('jewellery/' . ($parent ? $parent['slug'] . '/' : '') . $c['slug'])) . '" target="_blank" rel="noopener">' . icon('external', 15) . ' View on website</a>';
        }
        Admin::render('category', ['title' => $title, 'active' => 'categories', 'crumbs' => [['Categories', 'admin/categories']], 'actions' => $view,
            'c' => $c, 'errors' => $errors, 'tops' => $tops,
            'stats' => $c['id'] ? ['subs' => (int)Database::value('SELECT COUNT(*) FROM categories WHERE parent_id = ?', [$c['id']]),
                                   'designs' => (int)Database::value('SELECT COUNT(*) FROM designs WHERE category_id = ?', [$c['id']])] : null]);
    }

    private static function find(int $id): array
    {
        $c = Database::one('SELECT c.*, i.path_medium FROM categories c LEFT JOIN images i ON i.id = c.image_id WHERE c.id = ?', [$id]);
        if (!$c) {
            Router::notFound();
        }
        return $c;
    }
}
