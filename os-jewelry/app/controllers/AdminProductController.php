<?php
/**
 * Admin products. A "product" in the list = a design (what the shop shows as one product card);
 * each design has one or more style numbers (carat / back / length variants) with their own data and images.
 */
final class AdminProductController
{
    private const PER_PAGE = 40;

    /** Style form field => spreadsheet column (so the form and the import share CatalogWriter::normalise). */
    private const FORM = [
        'style_no' => 'STYLE NO', 'jewellery_type' => 'JEWELLERY TYPE', 'setting' => 'SETTING', 'stone' => 'STONE',
        'x_type' => 'X TYPE', 'carats' => 'CARATS', 'mp10' => 'MP-10', 'mp14' => 'MP-14', 'mp18' => 'MP-18',
        'total_carat' => 'TOTAL CARAT', 'side_stone' => 'SIDE STONE', 'x_type_name' => 'X TYPE NAME',
        'collection' => 'COLLECTION', 'product_group' => 'PRODUCT GROUP', 'title' => 'PRODUCT TITLE', 'video_url' => 'VIDEO URL',
    ];

    // ------------------------------------------------------------------ list

    public function index(array $p): void
    {
        Admin::user();
        $q = Admin::q('q');
        $cat = (int)Admin::q('cat');
        $shape = Admin::q('shape');
        $vis = Admin::q('vis');
        $sort = Admin::q('sort', 'category');
        $page = max(1, (int)Admin::q('page', '1'));

        $where = ['EXISTS (SELECT 1 FROM products px WHERE px.design_id = d.id AND px.deleted_at IS NULL)'];
        $params = [];
        if ($q !== '') {
            $where[] = '(d.title LIKE ? OR d.product_group LIKE ? OR EXISTS (SELECT 1 FROM products ps WHERE ps.design_id = d.id AND ps.deleted_at IS NULL AND ps.style_no LIKE ?))';
            array_push($params, "%$q%", "%$q%", '%' . strtoupper($q) . '%');
        }
        if ($cat) {
            $where[] = '(s.id = ? OR s.parent_id = ?)';
            array_push($params, $cat, $cat);
        }
        if ($shape !== '') {
            $where[] = 'd.stone = ?';
            $params[] = $shape;
        }
        if ($vis === 'visible') {
            $where[] = 'd.is_visible = 1';
        } elseif ($vis === 'hidden') {
            $where[] = '(d.is_visible = 0 OR NOT EXISTS (SELECT 1 FROM products pv WHERE pv.design_id = d.id AND pv.deleted_at IS NULL AND pv.is_visible = 1))';
        } elseif ($vis === 'featured') {
            $where[] = 'd.is_featured = 1';
        } elseif ($vis === 'noimages') {
            $where[] = 'EXISTS (SELECT 1 FROM products pn WHERE pn.design_id = d.id AND pn.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = pn.id))';
        }
        $order = [
            'category' => 't.sort_order, s.sort_order, d.sort_order, d.id',
            'title'    => 'd.title',
            'newest'   => 'd.id DESC',
            'updated'  => 'd.updated_at DESC',
        ][$sort] ?? 't.sort_order, s.sort_order, d.sort_order, d.id';
        $sqlWhere = implode(' AND ', $where);
        $from = 'FROM designs d LEFT JOIN categories s ON s.id = d.category_id LEFT JOIN categories t ON t.id = s.parent_id';

        $total = (int)Database::value("SELECT COUNT(*) $from WHERE $sqlWhere", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $rows = Database::all(
            "SELECT d.*, s.name AS sub_name, s.slug AS sub_slug, t.name AS top_name, t.slug AS top_slug,
                    (SELECT COUNT(*) FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL) AS styles,
                    (SELECT COUNT(*) FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL AND p.is_visible = 1) AS styles_visible,
                    (SELECT GROUP_CONCAT(style_no, ', ') FROM (SELECT style_no FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL ORDER BY " . ProductPage::DEFAULT_ORDER . " LIMIT 4)) AS style_list,
                    (SELECT MIN(carats) FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL) AS ct_min,
                    (SELECT MAX(carats) FROM products p WHERE p.design_id = d.id AND p.deleted_at IS NULL) AS ct_max,
                    (SELECT i.path_thumb FROM products p JOIN product_images pi ON pi.product_id = p.id JOIN images i ON i.id = pi.image_id
                      WHERE p.design_id = d.id AND p.deleted_at IS NULL ORDER BY " . ProductPage::DEFAULT_ORDER . ", pi.position LIMIT 1) AS thumb
             $from WHERE $sqlWhere ORDER BY $order LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);

        $newBtn = '<a class="adm-btn" href="' . e(url('admin/products/sheet')) . '">' . icon('list', 15) . ' Spreadsheet editor</a>'
            . '<a class="adm-btn adm-btn--primary" href="' . e(url('admin/products/new')) . '">' . icon('plus', 15) . ' Add product</a>';
        Admin::render('products', [
            'title' => 'Products', 'active' => 'products', 'actions' => $newBtn,
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages,
            'filters' => compact('q', 'cat', 'shape', 'vis', 'sort'),
            'tree' => self::categoryOptions(), 'shapes' => array_column(Database::all('SELECT DISTINCT stone FROM designs WHERE stone IS NOT NULL ORDER BY stone'), 'stone'),
        ]);
    }

    public function bulk(array $p): void
    {
        Admin::post();
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $action = (string)($_POST['action'] ?? '');
        if (!$ids) {
            Admin::flash('error', 'Nothing selected.');
            Admin::back('admin/products');
        }
        $in = implode(',', $ids);
        $n = count($ids);
        switch ($action) {
            case 'show':
                Database::run("UPDATE designs SET is_visible = 1, updated_at = ? WHERE id IN ($in)", [now()]);
                Database::run("UPDATE products SET is_visible = 1, updated_at = ? WHERE design_id IN ($in) AND deleted_at IS NULL", [now()]);
                Admin::flash('success', "$n product(s) are now visible on the website.");
                break;
            case 'hide':
                Database::run("UPDATE designs SET is_visible = 0, updated_at = ? WHERE id IN ($in)", [now()]);
                Admin::flash('success', "$n product(s) hidden from the website.");
                break;
            case 'feature':
            case 'unfeature':
                Database::run("UPDATE designs SET is_featured = ?, updated_at = ? WHERE id IN ($in)", [$action === 'feature' ? 1 : 0, now()]);
                Admin::flash('success', "$n product(s) " . ($action === 'feature' ? 'marked as featured.' : 'no longer featured.'));
                break;
            case 'move':
                $cat = (int)($_POST['category_id'] ?? 0);
                if (!Database::value('SELECT 1 FROM categories WHERE id = ? AND parent_id IS NOT NULL', [$cat])) {
                    Admin::flash('error', 'Choose a collection to move to.');
                    break;
                }
                Database::run("UPDATE designs SET category_id = ?, updated_at = ? WHERE id IN ($in)", [$cat, now()]);
                Admin::flash('success', "$n product(s) moved.");
                break;
            case 'trash':
                $pids = array_column(Database::all("SELECT id FROM products WHERE design_id IN ($in) AND deleted_at IS NULL"), 'id');
                $c = CatalogWriter::trash($pids);
                Admin::flash('success', "$n product(s) with $c style number(s) moved to the trash.");
                break;
            default:
                Admin::flash('error', 'Choose an action.');
        }
        Admin::back('admin/products');
    }

    // ------------------------------------------------------------------ design

    public function trashDesign(array $p): void
    {
        Admin::post();
        $d = self::findDesign((int)$p['id']);
        $c = CatalogWriter::trash(array_column(Database::all('SELECT id FROM products WHERE design_id = ? AND deleted_at IS NULL', [$d['id']]), 'id'));
        Admin::flash('success', "\"{$d['title']}\" and its $c style number(s) were moved to the trash.");
        redirect('admin/products', 303);
    }

    // ------------------------------------------------------------------ style number

    public function style(array $p): void
    {
        Admin::user();
        $s = self::findStyle((int)$p['id']);
        self::styleForm($s, [], $s['style_no']);
    }

    public function saveStyle(array $p): void
    {
        Admin::post();
        $s = self::findStyle((int)$p['id']);
        $n = self::normaliseForm();
        if ($n['errors']) {
            self::styleForm(self::formValues() + ['id' => $s['id'], 'deleted_at' => $s['deleted_at'], 'design_id' => $s['design_id']], $n['errors'], $s['style_no']);
            return;
        }
        try {
            $r = CatalogWriter::saveStyle($n, (int)$s['id']);
        } catch (RuntimeException $e) {
            self::styleForm(self::formValues() + ['id' => $s['id'], 'deleted_at' => $s['deleted_at'], 'design_id' => $s['design_id']], [$e->getMessage()], $s['style_no']);
            return;
        }
        Database::run('UPDATE products SET is_visible = ? WHERE id = ?', [empty($_POST['is_visible']) ? 0 : 1, $s['id']]);
        Admin::flash('success', 'Style ' . $n['style'] . ' saved.');
        redirect('admin/styles/' . $s['id'], 303);
    }

    public function toggleStyle(array $p): void
    {
        Admin::post();
        $s = self::findStyle((int)$p['id']);
        Database::run('UPDATE products SET is_visible = ?, updated_at = ? WHERE id = ?', [$s['is_visible'] ? 0 : 1, now(), $s['id']]);
        Admin::flash('success', $s['style_no'] . ($s['is_visible'] ? ' is now hidden.' : ' is now visible.'));
        Admin::back('admin/styles/' . $s['id']);
    }

    public function trashStyle(array $p): void
    {
        Admin::post();
        $s = self::findStyle((int)$p['id']);
        CatalogWriter::trash([$s['id']]);
        Admin::flash('success', $s['style_no'] . ' moved to the trash.');
        $left = Database::value('SELECT 1 FROM products WHERE design_id = ? AND deleted_at IS NULL', [$s['design_id']]);
        redirect($left ? 'admin/products/' . $s['design_id'] : 'admin/products', 303);
    }

    // ------------------------------------------------------------------ images

    public function uploadImages(array $p): void
    {
        Admin::post();
        $s = self::findStyle((int)$p['id']);
        $n = self::handleUploads((int)$s['id']);
        if ($n) {
            Admin::flash('success', "$n image(s) added.");
        } elseif (!isset($_SESSION['admin_flash'])) {
            Admin::flash('error', 'Choose one or more images to upload.');
        }
        redirect(Admin::returnTo('admin/styles/' . $s['id'] . '#images'), 303);
    }

    public function imageAction(array $p): void
    {
        Admin::post();
        $s = self::findStyle((int)$p['id']);
        $action = (string)($_POST['action'] ?? '');
        if (in_array($action, ['up', 'down', 'main', 'remove'], true)) {
            CatalogWriter::imageAction((int)$s['id'], (int)$p['image'], $action);
            Admin::flash('success', ['up' => 'Image moved up.', 'down' => 'Image moved down.', 'main' => 'Main image changed.', 'remove' => 'Image removed.'][$action]);
        }
        redirect(Admin::returnTo('admin/styles/' . $s['id'] . '#images'), 303);
    }

    // ------------------------------------------------------------------ trash

    public function trash(array $p): void
    {
        Admin::user();
        $rows = Database::all(
            'SELECT p.*, d.title, (SELECT i.path_thumb FROM product_images pi JOIN images i ON i.id = pi.image_id WHERE pi.product_id = p.id ORDER BY pi.position LIMIT 1) AS thumb
             FROM products p JOIN designs d ON d.id = p.design_id WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC, p.style_no');
        $empty = $rows ? '<form method="post" action="' . e(url('admin/trash/empty')) . '" data-confirm="Permanently delete all ' . count($rows) . ' style numbers in the trash? This cannot be undone.">'
            . Admin::field() . '<button class="adm-btn adm-btn--danger" type="submit">' . icon('trash', 15) . ' Empty trash</button></form>' : '';
        Admin::render('trash', ['title' => 'Trash', 'active' => 'trash', 'actions' => $empty, 'rows' => $rows]);
    }

    public function trashBulk(array $p): void
    {
        Admin::post();
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'restore') {
            Admin::flash('success', CatalogWriter::restore($ids) . ' style number(s) restored.');
        } elseif ($action === 'purge') {
            Admin::flash('success', CatalogWriter::purge($ids) . ' style number(s) permanently deleted.');
        }
        redirect('admin/trash', 303);
    }

    public function emptyTrash(array $p): void
    {
        Admin::post();
        Admin::flash('success', CatalogWriter::purge() . ' style number(s) permanently deleted.');
        redirect('admin/trash', 303);
    }

    // ------------------------------------------------------------------ helpers

    private static function styleForm(array $s, array $errors, string $title): void
    {
        $design = !empty($s['design_id']) ? Database::one('SELECT d.*, c.name AS sub_name FROM designs d LEFT JOIN categories c ON c.id = d.category_id WHERE d.id = ?', [$s['design_id']]) : null;
        if ($design && empty($s['product_group'])) {
            $s['product_group'] = $design['product_group'];
        }
        $images = $s['id'] ? Database::all('SELECT pi.position, pi.role, i.* FROM product_images pi JOIN images i ON i.id = pi.image_id WHERE pi.product_id = ? ORDER BY pi.position', [$s['id']]) : [];
        $crumbs = [['Products', 'admin/products']];
        if ($design) {
            $crumbs[] = [$design['title'], 'admin/products/' . $design['id']];
        }
        Admin::render('style', [
            'title' => $title, 'active' => 'products', 'crumbs' => $crumbs,
            's' => $s, 'design' => $design, 'errors' => $errors, 'images' => $images,
            'collections' => Database::all('SELECT c.name, k.name AS cat FROM collections c LEFT JOIN categories k ON k.id = c.category_id ORDER BY c.name'),
            'groups' => array_column(Database::all('SELECT DISTINCT product_group FROM designs ORDER BY product_group'), 'product_group'),
            'lists' => [
                'jewellery_type' => self::distinct('jewellery_type'), 'setting' => self::distinct('setting'),
                'stone' => self::distinct('stone'), 'x_type' => self::distinct('x_type'), 'x_type_name' => self::distinct('x_type_name'),
            ],
        ]);
    }

    private static function distinct(string $col): array
    {
        return array_column(Database::all("SELECT DISTINCT $col AS v FROM products WHERE $col IS NOT NULL AND $col <> '' ORDER BY v"), 'v');
    }

    private static function formValues(): array
    {
        $v = [];
        foreach (array_keys(self::FORM) as $k) {
            $v[$k] = trim((string)($_POST[$k] ?? ''));
        }
        return $v + ['id' => null, 'deleted_at' => null, 'is_visible' => empty($_POST['is_visible']) ? 0 : 1];
    }

    private static function normaliseForm(): array
    {
        $row = [];
        foreach (self::FORM as $field => $col) {
            $row[$col] = (string)($_POST[$field] ?? '');
        }
        return CatalogWriter::normalise($row);
    }

    private static function handleUploads(int $productId): int
    {
        $paths = [];
        foreach (Admin::files('images') as $f) {
            try {
                $paths[$f['name']] = Admin::uploadedImage($f);
            } catch (RuntimeException $e) {
                Admin::flash('error', $e->getMessage());
            }
        }
        return $paths ? CatalogWriter::addImages($productId, $paths) : 0;
    }

    private static function findDesign(int $id): array
    {
        $d = Database::one('SELECT d.*, s.slug AS sub_slug, s.name AS sub_name, t.slug AS top_slug, t.name AS top_name
                            FROM designs d LEFT JOIN categories s ON s.id = d.category_id LEFT JOIN categories t ON t.id = s.parent_id WHERE d.id = ?', [$id]);
        if (!$d) {
            Router::notFound();
        }
        return $d;
    }

    private static function findStyle(int $id): array
    {
        $s = Database::one('SELECT p.*, d.product_group FROM products p JOIN designs d ON d.id = p.design_id WHERE p.id = ?', [$id]);
        if (!$s) {
            Router::notFound();
        }
        return $s;
    }

    /** [ ['id', 'name', 'subs' => [[id, name], …]], … ] for category selects. */
    public static function categoryOptions(): array
    {
        $tops = Database::all('SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY sort_order, name');
        foreach ($tops as &$t) {
            $t['subs'] = Database::all('SELECT id, name, is_visible FROM categories WHERE parent_id = ? ORDER BY sort_order, name', [$t['id']]);
        }
        return $tops;
    }
}
