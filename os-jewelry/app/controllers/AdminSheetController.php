<?php
/**
 * Spreadsheet editor (Admin → Products → Spreadsheet): every style number as one row with the columns of the
 * catalogue database, edited like Excel. Saving uses the same rules as the bulk import (CatalogWriter):
 * a row's PRODUCT GROUP + STONE + SIDE STONE decide its product, COLLECTION decides the website collection.
 */
final class AdminSheetController
{
    private const SIZES = [100, 250, 500, 0];        // 0 = all

    /** Grid column => products/designs field (sheet only; images are read-only). */
    private const FIELDS = [
        'STYLE NO' => 'style_no', 'COLLECTION' => 'collection', 'PRODUCT GROUP' => 'product_group', 'JEWELLERY TYPE' => 'jewellery_type',
        'SETTING' => 'setting', 'STONE' => 'stone', 'SIDE STONE' => 'side_stone', 'X TYPE' => 'x_type', 'X TYPE NAME' => 'x_type_name',
        'CARATS' => 'carats', 'TOTAL CARAT' => 'total_carat', 'MP-10' => 'mp10', 'MP-14' => 'mp14', 'MP-18' => 'mp18',
        'PRODUCT TITLE' => 'title', 'VIDEO URL' => 'video_url',
    ];

    public function index(array $p): void
    {
        Admin::user();
        $q = Admin::q('q');
        $col = Admin::q('collection');
        $size = (int)Admin::q('size', '250');
        $size = in_array($size, self::SIZES, true) ? $size : 250;
        $page = max(1, (int)Admin::q('page', '1'));

        $where = ['p.deleted_at IS NULL'];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.style_no LIKE ? OR d.product_group LIKE ? OR d.title LIKE ? OR p.stone LIKE ?)';
            array_push($params, '%' . strtoupper($q) . '%', '%' . strtoupper($q) . '%', "%$q%", '%' . strtoupper($q) . '%');
        }
        if ($col !== '') {
            $where[] = 'p.collection = ?';
            $params[] = $col;
        }
        $sqlWhere = implode(' AND ', $where);
        $total = (int)Database::value("SELECT COUNT(*) FROM products p JOIN designs d ON d.id = p.design_id WHERE $sqlWhere", $params);
        $pages = $size ? max(1, (int)ceil($total / $size)) : 1;
        $page = min($page, $pages);
        $limit = $size ? ' LIMIT ' . $size . ' OFFSET ' . (($page - 1) * $size) : '';
        $rows = Database::all(
            "SELECT p.id, p.design_id, p.style_no, p.collection, d.product_group, p.jewellery_type, p.setting, p.stone, p.side_stone, p.x_type, p.x_type_name,
                    p.carats, p.total_carat, p.mp10, p.mp14, p.mp18, p.title, p.video_url, p.is_visible, p.price10, p.price14, p.price18,
                    (SELECT COUNT(*) FROM product_images pi WHERE pi.product_id = p.id) AS images
             FROM products p JOIN designs d ON d.id = p.design_id
             WHERE $sqlWhere ORDER BY p.collection, d.product_group, d.stone, d.side_stone, " . ProductPage::DEFAULT_ORDER . $limit, $params);
        foreach ($rows as &$r) {
            foreach (['carats', 'total_carat', 'mp10', 'mp14', 'mp18', 'price10', 'price14', 'price18'] as $f) {
                $r[$f] = $r[$f] === null ? '' : (string)($r[$f] + 0);
            }
            foreach ($r as $k => $v) {
                if ($v === null) {
                    $r[$k] = '';
                }
            }
            $r['is_visible'] = (int)$r['is_visible'];
        }
        unset($r);
        $distinct = fn($c) => array_column(Database::all("SELECT DISTINCT $c AS v FROM products WHERE $c IS NOT NULL AND $c <> '' ORDER BY v"), 'v');
        $actions = '<a class="adm-btn" href="' . e(url('admin/import')) . '">' . icon('upload', 15) . ' Import / Export</a>'
                 . '<a class="adm-btn" href="' . e(url('admin/products')) . '">' . icon('box', 15) . ' Product list</a>';
        Admin::render('sheet', [
            'title' => 'Spreadsheet editor', 'active' => 'products', 'crumbs' => [['Products', 'admin/products']], 'actions' => $actions,
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'size' => $size, 'sizes' => self::SIZES,
            'filters' => ['q' => $q, 'collection' => $col],
            'collections' => Database::all('SELECT k.name, c.name AS cat FROM collections k LEFT JOIN categories c ON c.id = k.category_id ORDER BY k.name'),
            'lists' => [
                'product_group' => array_column(Database::all('SELECT DISTINCT product_group AS v FROM designs ORDER BY v'), 'v'),
                'jewellery_type' => $distinct('jewellery_type'), 'setting' => $distinct('setting'), 'stone' => $distinct('stone'),
                'x_type' => $distinct('x_type'), 'x_type_name' => array_values(array_unique(array_merge(['Style Type', 'Earring Back', 'Length'], $distinct('x_type_name')))),
            ],
        ]);
    }

    /**
     * POST admin/products/sheet (JSON): {rows: [{key, id|null, style_no, …, is_visible, price10…}], trash: [ids]}
     * Each row is saved on its own; the answer says per row whether it was saved or why not.
     */
    public function save(array $p): void
    {
        Admin::user();
        $sent = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($sent === '' || !hash_equals(Admin::csrf(), $sent)) {
            self::json(['error' => 'The page expired. Reload it and try again.'], 403);
        }
        $in = json_decode(file_get_contents('php://input') ?: '[]', true);
        $in = is_array($in) ? $in : [];
        $results = [];
        $stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => 0, 'trashed' => 0];

        foreach (array_slice((array)($in['rows'] ?? []), 0, 2000) as $r) {
            if (!is_array($r)) {
                continue;
            }
            $key = (string)($r['key'] ?? '');
            $id = isset($r['id']) && $r['id'] !== '' && $r['id'] !== null ? (int)$r['id'] : null;
            $row = [];
            foreach (self::FIELDS as $colName => $field) {
                $row[$colName] = (string)($r[$field] ?? '');
            }
            $n = CatalogWriter::normalise($row);
            $errors = $n['errors'];
            // rows pasted with database headers update an existing style number (like the bulk import)
            if (!$errors && $id === null && !empty($r['upsert'])) {
                $existing = Database::value('SELECT id FROM products WHERE style_no = ? AND deleted_at IS NULL', [$n['style']]);
                $id = $existing ? (int)$existing : null;
            }
            if (!$errors && $id === null && Database::value('SELECT 1 FROM products WHERE style_no = ?', [$n['style']])) {
                $errors[] = "Style number {$n['style']} already exists" . (Database::value('SELECT 1 FROM products WHERE style_no = ? AND deleted_at IS NOT NULL', [$n['style']]) ? ' (in the trash)' : '');
            }
            if ($id !== null && !Database::value('SELECT 1 FROM products WHERE id = ? AND deleted_at IS NULL', [$id])) {
                $errors[] = 'This row no longer exists (deleted elsewhere). Reload the page.';
            }
            $extra = ['is_visible' => empty($r['is_visible']) ? 0 : 1];
            foreach (['price10', 'price14', 'price18'] as $f) {
                $v = str_replace(',', '.', trim((string)($r[$f] ?? '')));
                if ($v !== '' && (!is_numeric($v) || (float)$v < 0)) {
                    $errors[] = strtoupper(str_replace('price', 'price ', $f)) . 'K must be a number';
                }
                $extra[$f] = $v === '' ? null : round((float)$v, 2);
            }
            if ($errors) {
                $stats['errors']++;
                $results[] = ['key' => $key, 'ok' => false, 'errors' => array_values(array_unique($errors))];
                continue;
            }
            try {
                $res = CatalogWriter::saveStyle($n, $id);
                $before = Database::one('SELECT is_visible, price10, price14, price18 FROM products WHERE id = ?', [$res['id']]);
                $extraChanged = (int)$before['is_visible'] !== $extra['is_visible'];
                foreach (['price10', 'price14', 'price18'] as $f) {
                    $extraChanged = $extraChanged || (string)($before[$f] === null ? '' : $before[$f] + 0) !== (string)($extra[$f] === null ? '' : $extra[$f] + 0);
                }
                if ($extraChanged) {
                    Database::run('UPDATE products SET is_visible = ?, price10 = ?, price14 = ?, price18 = ?, updated_at = ? WHERE id = ?',
                        [$extra['is_visible'], $extra['price10'], $extra['price14'], $extra['price18'], now(), $res['id']]);
                }
                $stats[$res['created'] ? 'created' : ($res['changed'] || $extraChanged ? 'updated' : 'unchanged')]++;
                $design = (int)Database::value('SELECT design_id FROM products WHERE id = ?', [$res['id']]);
                $results[] = ['key' => $key, 'ok' => true, 'id' => $res['id'], 'design_id' => $design, 'created' => $res['created'], 'style_no' => $n['style']];
            } catch (Throwable $e) {
                $stats['errors']++;
                $results[] = ['key' => $key, 'ok' => false, 'errors' => [$e->getMessage()]];
            }
        }

        $trash = array_values(array_filter(array_map('intval', (array)($in['trash'] ?? []))));
        if ($trash) {
            $stats['trashed'] = CatalogWriter::trash($trash);
        }
        self::json(['results' => $results, 'stats' => $stats]);
    }

    private static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
