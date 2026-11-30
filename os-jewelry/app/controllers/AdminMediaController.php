<?php
/**
 * Admin media library: every image of the site (product and category photos) in one place.
 * Upload (kept in the library until used), search / filter, details (alt text, metal tone, sizes, where used),
 * attach to style numbers, detach, delete, bulk actions, and a JSON picker used by the product / category editors.
 * Images are stored once (content hash) as WebP in three sizes – see ImageProcessor.
 */
final class AdminMediaController
{
    private const PER_PAGE = 60;

    /** Filters shared by the grid and the picker. */
    private static function query(array $f): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($f['q'] !== '') {
            $where[] = '(i.original_name LIKE ? OR i.alt LIKE ? OR i.hash LIKE ? OR EXISTS (SELECT 1 FROM product_images x JOIN products p ON p.id = x.product_id
                         WHERE x.image_id = i.id AND (p.style_no LIKE ? OR p.collection LIKE ?)))';
            array_push($params, "%{$f['q']}%", "%{$f['q']}%", "{$f['q']}%", '%' . strtoupper($f['q']) . '%', '%' . strtoupper($f['q']) . '%');
        }
        if (in_array($f['tone'], ['yellow', 'white', 'rose'], true)) {
            $where[] = 'i.tone = ?';
            $params[] = $f['tone'];
        }
        $used = '(EXISTS (SELECT 1 FROM product_images x WHERE x.image_id = i.id) OR EXISTS (SELECT 1 FROM categories c WHERE c.image_id = i.id))';
        if ($f['usage'] === 'used') {
            $where[] = $used;
        } elseif ($f['usage'] === 'unused') {
            $where[] = "NOT $used";
        } elseif ($f['usage'] === 'categories') {
            $where[] = 'EXISTS (SELECT 1 FROM categories c WHERE c.image_id = i.id)';
        }
        $order = ['newest' => 'i.id DESC', 'oldest' => 'i.id', 'name' => 'i.original_name, i.id', 'most' => 'uses DESC, i.id DESC'][$f['sort']] ?? 'i.id DESC';
        return [implode(' AND ', $where), $params, $order];
    }

    private static function filters(): array
    {
        return ['q' => Admin::q('q'), 'tone' => Admin::q('tone'), 'usage' => Admin::q('usage'), 'sort' => Admin::q('sort', 'newest')];
    }

    private const SELECT = "SELECT i.*, (SELECT COUNT(*) FROM product_images x WHERE x.image_id = i.id) AS uses,
                                   (SELECT COUNT(*) FROM categories c WHERE c.image_id = i.id) AS cat_uses,
                                   (SELECT p.style_no FROM product_images x JOIN products p ON p.id = x.product_id WHERE x.image_id = i.id ORDER BY p.style_no LIMIT 1) AS first_style
                            FROM images i";

    public function index(array $p): void
    {
        Admin::user();
        $f = self::filters();
        [$where, $params, $order] = self::query($f);
        $page = max(1, (int)Admin::q('page', '1'));
        $total = (int)Database::value("SELECT COUNT(*) FROM images i WHERE $where", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $items = Database::all(self::SELECT . " WHERE $where ORDER BY $order LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);
        $stats = Database::one("SELECT COUNT(*) AS total,
                                       SUM(CASE WHEN EXISTS (SELECT 1 FROM product_images x WHERE x.image_id = i.id) OR EXISTS (SELECT 1 FROM categories c WHERE c.image_id = i.id) THEN 0 ELSE 1 END) AS unused
                                FROM images i");
        $bytes = 0;
        foreach (Database::all('SELECT path_large, path_medium, path_thumb FROM images') as $r) {
            foreach ($r as $path) {
                $bytes += is_file(APP_ROOT . '/' . $path) ? filesize(APP_ROOT . '/' . $path) : 0;
            }
        }
        Admin::render('media', ['title' => 'Media library', 'active' => 'media',
            'items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f,
            'stats' => ['total' => (int)$stats['total'], 'unused' => (int)$stats['unused'], 'mb' => round($bytes / 1048576, 1)]]);
    }

    /** POST admin/media/upload – images go into the library (kept until deleted), optionally attached right away. */
    public function upload(array $p): void
    {
        Admin::post();
        $ids = [];
        $known = 0;
        foreach (Admin::files('images') as $f) {
            try {
                $tmp = Admin::uploadedImage($f);
                $known += Database::value('SELECT 1 FROM images WHERE hash = ?', [md5_file($tmp)]) ? 1 : 0;   // identical file already stored
                $id = ImageProcessor::import($tmp, $f['name']);
                Database::run('UPDATE images SET keep = 1 WHERE id = ?', [$id]);
                $ids[] = $id;
            } catch (Throwable $e) {
                Admin::flash('error', $e->getMessage());
            }
        }
        if ($ids) {
            $styles = trim((string)($_POST['styles'] ?? ''));
            $new = count($ids) - $known;
            $msg = ($new ? "$new image(s) added to the library." : '') . ($known ? " $known image(s) were already in the library (stored once)." : '');
            if ($styles !== '') {
                [$n, $missing] = self::attachToStyles($ids, $styles);
                $msg .= " Attached to $n style number(s)." . ($missing ? ' Not found: ' . implode(', ', $missing) . '.' : '');
            }
            Admin::flash('success', $msg);
        } elseif (!isset($_SESSION['admin_flash'])) {
            Admin::flash('error', 'Choose one or more images to upload.');
        }
        redirect(Admin::returnTo('admin/media'), 303);
    }

    public function show(array $p): void
    {
        Admin::user();
        $im = self::find((int)$p['id']);
        $uses = Database::all('SELECT p.id, p.style_no, p.design_id, p.deleted_at, x.position, d.title FROM product_images x JOIN products p ON p.id = x.product_id
                               JOIN designs d ON d.id = p.design_id WHERE x.image_id = ? ORDER BY d.title, p.style_no', [$im['id']]);
        $cats = Database::all('SELECT id, name FROM categories WHERE image_id = ?', [$im['id']]);
        $files = [];
        foreach (['large' => 'path_large', 'medium' => 'path_medium', 'thumb' => 'path_thumb'] as $label => $k) {
            $abs = APP_ROOT . '/' . $im[$k];
            $size = is_file($abs) ? @getimagesize($abs) : null;
            $files[$label] = ['url' => absolute_url($im[$k]), 'path' => $im[$k], 'kb' => is_file($abs) ? round(filesize($abs) / 1024) : 0,
                              'dim' => $size ? $size[0] . ' × ' . $size[1] : '—'];
        }
        $prev = Database::value('SELECT id FROM images WHERE id > ? ORDER BY id LIMIT 1', [$im['id']]);
        $next = Database::value('SELECT id FROM images WHERE id < ? ORDER BY id DESC LIMIT 1', [$im['id']]);
        Admin::render('media-item', ['title' => $im['original_name'] ?: 'Image ' . $im['id'], 'active' => 'media', 'crumbs' => [['Media library', 'admin/media']],
            'im' => $im, 'uses' => $uses, 'cats' => $cats, 'files' => $files, 'prev' => $prev, 'next' => $next]);
    }

    public function update(array $p): void
    {
        Admin::post();
        $im = self::find((int)$p['id']);
        $tone = in_array($_POST['tone'] ?? '', ['yellow', 'white', 'rose'], true) ? $_POST['tone'] : $im['tone'];
        Database::run('UPDATE images SET alt = ?, tone = ?, keep = ?, original_name = ? WHERE id = ?', [
            mb_substr(trim((string)($_POST['alt'] ?? '')), 0, 250) ?: null, $tone, empty($_POST['keep']) ? 0 : 1,
            mb_substr(trim((string)($_POST['original_name'] ?? '')), 0, 200) ?: $im['original_name'], $im['id'],
        ]);
        Admin::flash('success', 'Image details saved.');
        redirect('admin/media/' . $im['id'], 303);
    }

    public function attach(array $p): void
    {
        Admin::post();
        $im = self::find((int)$p['id']);
        [$n, $missing] = self::attachToStyles([(int)$im['id']], (string)($_POST['styles'] ?? ''));
        $n ? Admin::flash('success', "Attached to $n style number(s).") : Admin::flash('error', 'No style numbers attached.');
        if ($missing) {
            Admin::flash('info', 'Not found: ' . implode(', ', $missing));
        }
        redirect('admin/media/' . $im['id'], 303);
    }

    public function detach(array $p): void
    {
        Admin::post();
        $im = self::find((int)$p['id']);
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($pid) {
            // detached from the library page = keep it in the library (the automatic clean-up would delete it otherwise)
            Database::run('UPDATE images SET keep = 1 WHERE id = ?', [$im['id']]);
            CatalogWriter::imageAction($pid, (int)$im['id'], 'remove');          // keeps the order of the other images
            Admin::flash('success', 'Image removed from that style number.');
        }
        redirect('admin/media/' . $im['id'], 303);
    }

    public function delete(array $p): void
    {
        Admin::post();
        $im = self::find((int)$p['id']);
        $n = self::deleteImages([(int)$im['id']], !empty($_POST['force']));
        $n ? Admin::flash('success', 'Image deleted.') : Admin::flash('error', 'This image is still used. Detach it first, or use "Delete everywhere".');
        redirect($n ? 'admin/media' : 'admin/media/' . $im['id'], 303);
    }

    public function bulk(array $p): void
    {
        Admin::post();
        $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
        $action = (string)($_POST['action'] ?? '');
        if (!$ids) {
            Admin::flash('error', 'Select one or more images.');
        } elseif ($action === 'delete') {
            $n = self::deleteImages($ids, false);
            Admin::flash($n ? 'success' : 'error', "$n image(s) deleted." . ($n < count($ids) ? ' ' . (count($ids) - $n) . ' still used and skipped – detach them first.' : ''));
        } elseif ($action === 'attach') {
            [$n, $missing] = self::attachToStyles($ids, (string)($_POST['styles'] ?? ''));
            Admin::flash($n ? 'success' : 'error', count($ids) . " image(s) attached to $n style number(s)." . ($missing ? ' Not found: ' . implode(', ', $missing) : ''));
        } elseif ($action === 'keep' || $action === 'unkeep') {
            Database::run('UPDATE images SET keep = ? WHERE id IN (' . implode(',', $ids) . ')', [$action === 'keep' ? 1 : 0]);
            Admin::flash('success', count($ids) . ' image(s) ' . ($action === 'keep' ? 'kept in the library.' : 'no longer kept (deleted automatically when unused).'));
        } elseif (in_array($action, ['tone-yellow', 'tone-white', 'tone-rose'], true)) {
            Database::run('UPDATE images SET tone = ? WHERE id IN (' . implode(',', $ids) . ')', [substr($action, 5)]);
            Admin::flash('success', count($ids) . ' image(s) set to ' . substr($action, 5) . ' metal.');
        }
        Admin::back('admin/media');
    }

    /** GET admin/media/picker (JSON) – images for the "Choose from library" dialog. */
    public function picker(array $p): void
    {
        Admin::user();
        $f = self::filters();
        [$where, $params, $order] = self::query($f);
        $page = max(1, (int)Admin::q('page', '1'));
        $per = 48;
        $total = (int)Database::value("SELECT COUNT(*) FROM images i WHERE $where", $params);
        $items = array_map(fn($r) => [
            'id' => (int)$r['id'], 'thumb' => url($r['path_thumb']), 'medium' => url($r['path_medium']),
            'name' => $r['original_name'], 'style' => $r['first_style'], 'uses' => (int)$r['uses'] + (int)$r['cat_uses'], 'tone' => $r['tone'],
        ], Database::all(self::SELECT . " WHERE $where ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $params));
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['items' => $items, 'total' => $total, 'page' => $page, 'pages' => max(1, (int)ceil($total / $per))], JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** POST admin/styles/{id}/images/attach – add library images (image_ids[]) to one style number. */
    public function attachToStyle(array $p): void
    {
        Admin::post();
        $pid = (int)$p['id'];
        $s = Database::one('SELECT id, style_no, design_id FROM products WHERE id = ?', [$pid]);
        if (!$s) {
            Router::notFound();
        }
        $n = self::attachIds($pid, array_map('intval', (array)($_POST['image_ids'] ?? [])));
        Admin::flash($n ? 'success' : 'info', $n ? "$n image(s) from the library added to {$s['style_no']}." : 'Those images were already attached.');
        redirect(Admin::returnTo('admin/products/' . $s['design_id'] . '?variant=' . $pid . '#media'), 303);
    }

    // ------------------------------------------------------------------ helpers

    /** Adds images to a style after its current images (no duplicates). */
    private static function attachIds(int $productId, array $imageIds): int
    {
        $n = 0;
        Database::transaction(function () use ($productId, $imageIds, &$n) {
            $pos = (int)Database::value('SELECT COALESCE(MAX(position), 0) FROM product_images WHERE product_id = ?', [$productId]);
            foreach (array_unique($imageIds) as $id) {
                if (!$id || !Database::value('SELECT 1 FROM images WHERE id = ?', [$id])
                    || Database::value('SELECT 1 FROM product_images WHERE product_id = ? AND image_id = ?', [$productId, $id])) {
                    continue;
                }
                Database::insert('product_images', ['product_id' => $productId, 'image_id' => $id, 'position' => ++$pos, 'role' => $pos === 1 ? 'main' : 'photo']);
                $n++;
            }
        });
        return $n;
    }

    /** @return array{0: int, 1: string[]} number of style numbers changed, style numbers not found */
    private static function attachToStyles(array $imageIds, string $styles): array
    {
        $list = array_values(array_unique(array_filter(array_map(fn($s) => mb_strtoupper(trim($s)), preg_split('/[\s,;]+/', $styles)))));
        $changed = 0;
        $missing = [];
        foreach ($list as $style) {
            $pid = Database::value('SELECT id FROM products WHERE style_no = ? AND deleted_at IS NULL', [$style]);
            if (!$pid) {
                $missing[] = $style;
                continue;
            }
            $changed += self::attachIds((int)$pid, $imageIds) ? 1 : 0;
        }
        return [$changed, $missing];
    }

    /** Deletes images (files + rows). Without $force only unused images are deleted. Returns the number deleted. */
    private static function deleteImages(array $ids, bool $force): int
    {
        $n = 0;
        foreach ($ids as $id) {
            $im = Database::one('SELECT * FROM images WHERE id = ?', [$id]);
            if (!$im) {
                continue;
            }
            $used = Database::value('SELECT 1 FROM product_images WHERE image_id = ?', [$id]) || Database::value('SELECT 1 FROM categories WHERE image_id = ?', [$id]);
            if ($used && !$force) {
                continue;
            }
            Database::transaction(function () use ($id) {
                foreach (array_column(Database::all('SELECT product_id FROM product_images WHERE image_id = ?', [$id]), 'product_id') as $pid) {
                    CatalogWriter::imageAction((int)$pid, $id, 'remove');
                }
                Database::run('UPDATE categories SET image_id = NULL WHERE image_id = ?', [$id]);
                Database::run('DELETE FROM images WHERE id = ?', [$id]);
            });
            foreach (['path_large', 'path_medium', 'path_thumb'] as $k) {
                if (is_file(APP_ROOT . '/' . $im[$k])) {
                    @unlink(APP_ROOT . '/' . $im[$k]);
                }
            }
            $n++;
        }
        return $n;
    }

    private static function find(int $id): array
    {
        $im = Database::one('SELECT * FROM images WHERE id = ?', [$id]);
        if (!$im) {
            Router::notFound();
        }
        return $im;
    }
}
