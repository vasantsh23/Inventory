<?php
/**
 * Admin bulk import / export / delete.
 *  - Import: upload .xlsx or .csv in the database layout (CatalogWriter::COLUMNS). A preview shows new, changed,
 *    unchanged and error rows; nothing changes until "Apply". Images come from the IMAGE columns (URLs) or from an
 *    optional ZIP whose folders (or file name prefixes) are style numbers.
 *  - Export: the whole catalogue as .xlsx or .csv in the same layout (re-importable).
 *  - Bulk delete: paste style numbers → moved to the trash.
 */
final class AdminImportController
{
    private const IMAGE_EXT = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
    private const MAX_ZIP_BYTES = 800 * 1024 * 1024;

    private static function dir(): string
    {
        $d = APP_ROOT . '/storage/imports';
        if (!is_dir($d)) {
            mkdir($d, 0775, true);
        }
        return $d;
    }

    // ------------------------------------------------------------------ page

    public function index(array $p): void
    {
        Admin::user();
        $imp = $_SESSION['admin_import'] ?? null;
        if ($imp && is_file($imp['json'])) {
            $preview = json_decode((string)file_get_contents($imp['json']), true) ?: [];
            $show = Admin::q('show', 'changes');
            Admin::render('import-preview', ['title' => 'Import preview', 'active' => 'import', 'crumbs' => [['Import / Export', 'admin/import']],
                'imp' => $imp, 'rows' => $preview, 'show' => $show]);
            return;
        }
        unset($_SESSION['admin_import']);
        Admin::render('import', [
            'title' => 'Import / Export', 'active' => 'import',
            'runs' => Database::all('SELECT r.*, a.email FROM import_runs r LEFT JOIN admin_users a ON a.id = r.admin_id ORDER BY r.id DESC LIMIT 10'),
            'counts' => ['styles' => (int)Database::value('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL')],
        ]);
    }

    // ------------------------------------------------------------------ upload → preview

    public function upload(array $p): void
    {
        Admin::post();
        self::cleanup();
        $file = $_FILES['sheet'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Admin::flash('error', 'Choose a spreadsheet (.xlsx or .csv) to import.');
            redirect('admin/import', 303);
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            Admin::flash('error', 'Only .xlsx and .csv files can be imported.');
            redirect('admin/import', 303);
        }
        $token = bin2hex(random_bytes(8));
        $path = self::dir() . "/$token.$ext";
        move_uploaded_file($file['tmp_name'], $path);

        try {
            $rows = self::readRows($path, $ext);
        } catch (Throwable $e) {
            @unlink($path);
            Admin::flash('error', 'The file could not be read: ' . $e->getMessage());
            redirect('admin/import', 303);
        }
        if (!$rows || !array_key_exists('STYLE NO', $rows[0])) {
            @unlink($path);
            Admin::flash('error', 'The first row must contain the column names (at least "STYLE NO"). Use "Download template" for the right layout.');
            redirect('admin/import', 303);
        }

        // optional ZIP with images
        $zipDir = null;
        $zipFile = $_FILES['zip'] ?? null;
        if ($zipFile && $zipFile['error'] === UPLOAD_ERR_OK) {
            try {
                $zipDir = self::extractZip($zipFile['tmp_name'], self::dir() . "/$token");
            } catch (Throwable $e) {
                @unlink($path);
                Admin::flash('error', 'The image ZIP could not be read: ' . $e->getMessage());
                redirect('admin/import', 303);
            }
        }
        $zipImages = $zipDir ? self::zipImageMap($zipDir) : [];

        // analyse every row
        $preview = [];
        $seen = [];
        foreach ($rows as $i => $row) {
            if (!array_filter($row, fn($v) => trim((string)$v) !== '')) {
                continue;        // empty line
            }
            $n = CatalogWriter::normalise($row);
            $line = ['line' => $i + 2, 'style' => $n['style'], 'group' => $n['group'], 'stone' => $n['data']['stone'],
                     'collection' => $n['data']['collection'], 'errors' => $n['errors'], 'fields' => [], 'deleted' => false,
                     'images' => count($zipImages[$n['style']] ?? []) ?: count($n['images']), 'imgsrc' => isset($zipImages[$n['style']]) ? 'zip' : ($n['images'] ? 'url' : '')];
            if ($n['style'] !== '' && isset($seen[$n['style']])) {
                $line['errors'][] = 'Style number appears more than once in the file (line ' . $seen[$n['style']] . ')';
            }
            $seen[$n['style']] = $i + 2;
            if ($line['errors']) {
                $line['status'] = 'error';
            } else {
                $d = CatalogWriter::diff($n);
                $line['fields'] = $d['fields'];
                $line['deleted'] = !empty($d['deleted']);
                $line['status'] = $d['new'] ? 'new' : ($d['fields'] || $line['deleted'] ? 'changed' : 'unchanged');
            }
            $preview[] = $line;
        }
        $counts = array_count_values(array_column($preview, 'status')) + ['new' => 0, 'changed' => 0, 'unchanged' => 0, 'error' => 0];
        $json = self::dir() . "/$token.json";
        file_put_contents($json, json_encode($preview));
        $_SESSION['admin_import'] = [
            'token' => $token, 'file' => $path, 'ext' => $ext, 'json' => $json, 'zip' => $zipDir, 'name' => $file['name'],
            'counts' => $counts, 'total' => count($preview), 'zip_styles' => count($zipImages),
            'with_images' => !empty($_POST['with_images']), 'restore' => !empty($_POST['restore']),
        ];
        redirect('admin/import', 303);
    }

    public function cancel(array $p): void
    {
        Admin::post();
        self::cleanup();
        Admin::flash('info', 'Import cancelled – nothing was changed.');
        redirect('admin/import', 303);
    }

    // ------------------------------------------------------------------ apply

    public function apply(array $p): void
    {
        $admin = Admin::post();
        $imp = $_SESSION['admin_import'] ?? null;
        if (!$imp || !is_file($imp['file'])) {
            Admin::flash('error', 'The import expired. Please upload the file again.');
            redirect('admin/import', 303);
        }
        @set_time_limit(0);
        $rows = self::readRows($imp['file'], $imp['ext']);
        $zipImages = $imp['zip'] ? self::zipImageMap($imp['zip']) : [];
        $stats = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'restored' => 0, 'errors' => 0, 'images' => 0, 'image_errors' => 0];
        $problems = [];
        $runId = Database::insert('import_runs', ['source' => $imp['name'], 'started_at' => now(), 'admin_id' => $admin['id']]);

        $seen = [];
        foreach ($rows as $i => $row) {
            if (!array_filter($row, fn($v) => trim((string)$v) !== '')) {
                continue;
            }
            $n = CatalogWriter::normalise($row);
            $duplicate = $n['style'] !== '' && isset($seen[$n['style']]);     // same rule as the preview: only the first row counts
            $seen[$n['style']] = true;
            if ($n['errors'] || $duplicate) {
                $stats['errors']++;
                continue;
            }
            try {
                $r = CatalogWriter::saveStyle($n);
                if ($r['created']) {
                    $stats['created']++;
                } elseif ($r['changed']) {
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
                if ($imp['restore'] && Database::value('SELECT deleted_at FROM products WHERE id = ?', [$r['id']])) {
                    CatalogWriter::restore([$r['id']]);
                    $stats['restored']++;
                }
                if ($imp['with_images']) {
                    $paths = [];
                    $sources = isset($zipImages[$n['style']]) ? $zipImages[$n['style']] : $n['images'];
                    $temp = [];
                    foreach ($sources as $src) {
                        try {
                            [$path, $isTemp] = self::resolveImage($src);
                            $paths[basename($src)] = $path;
                            if ($isTemp) {
                                $temp[] = $path;
                            }
                        } catch (Throwable $e) {
                            $stats['image_errors']++;
                            $problems[] = "{$n['style']}: " . $e->getMessage();
                        }
                    }
                    if ($paths && !self::sameImages($r['id'], $paths)) {
                        $stats['images'] += CatalogWriter::addImages($r['id'], $paths, true);
                    }
                    foreach ($temp as $t) {
                        @unlink($t);
                    }
                }
            } catch (Throwable $e) {
                $stats['errors']++;
                $problems[] = "{$n['style']}: " . $e->getMessage();
            }
        }
        CatalogWriter::removeUnusedImages();
        Database::run('UPDATE import_runs SET finished_at = ?, stats_json = ? WHERE id = ?', [now(), json_encode($stats + ['problems' => array_slice($problems, 0, 50)]), $runId]);
        self::cleanup();

        Admin::flash('success', "Import finished: {$stats['created']} new, {$stats['updated']} updated, {$stats['unchanged']} unchanged"
            . ($stats['restored'] ? ", {$stats['restored']} restored from the trash" : '')
            . ($stats['images'] ? ", {$stats['images']} images added" : '') . '.');
        if ($stats['errors'] || $problems) {
            Admin::flash('error', ($stats['errors'] ? "{$stats['errors']} row(s) skipped because of errors. " : '') . implode(' · ', array_slice($problems, 0, 5)) . (count($problems) > 5 ? ' …' : ''));
        }
        redirect('admin/import', 303);
    }

    // ------------------------------------------------------------------ bulk delete

    public function deleteList(array $p): void
    {
        Admin::post();
        $list = array_values(array_unique(array_filter(array_map(fn($s) => mb_strtoupper(trim($s)), preg_split('/[\s,;]+/', (string)($_POST['styles'] ?? ''))))));
        if (!$list) {
            Admin::flash('error', 'Paste one or more style numbers.');
            redirect('admin/import', 303);
        }
        $found = Database::all('SELECT id, style_no FROM products WHERE deleted_at IS NULL AND style_no IN (' . implode(',', array_fill(0, count($list), '?')) . ')', $list);
        $n = CatalogWriter::trash(array_column($found, 'id'));
        $missing = array_diff($list, array_column($found, 'style_no'));
        Admin::flash('success', "$n style number(s) moved to the trash. You can restore them from the Trash.");
        if ($missing) {
            Admin::flash('info', 'Not found (or already deleted): ' . implode(', ', array_slice($missing, 0, 30)) . (count($missing) > 30 ? ' …' : ''));
        }
        redirect('admin/import', 303);
    }

    // ------------------------------------------------------------------ export

    public function export(array $p): void
    {
        Admin::user();
        $format = $p['format'];
        $template = Admin::q('template') === '1';
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            Router::notFound();
        }
        $rows = [];
        if (!$template) {
            $images = [];
            foreach (Database::all('SELECT pi.product_id, i.path_large FROM product_images pi JOIN images i ON i.id = pi.image_id ORDER BY pi.product_id, pi.position') as $im) {
                $images[$im['product_id']][] = absolute_url($im['path_large']);
            }
            $products = Database::all('SELECT p.*, d.product_group FROM products p JOIN designs d ON d.id = p.design_id WHERE p.deleted_at IS NULL ORDER BY p.collection, d.product_group, ' . ProductPage::DEFAULT_ORDER);
            foreach ($products as $r) {
                $img = array_pad(array_slice($images[$r['id']] ?? [], 0, 5), 5, null);
                $num = fn($v) => $v === null || $v === '' ? null : $v + 0;
                $rows[] = [$r['style_no'], $r['jewellery_type'], $r['setting'], $r['stone'], $r['x_type'], $num($r['carats']), $num($r['mp10']), $num($r['mp14']),
                    $num($r['mp18']), $num($r['total_carat']), $r['side_stone'], $r['x_type_name'], $r['collection'], $r['product_group'], $r['title'],
                    $img[0], $img[1], $img[2], $img[3], $img[4], $r['video_url']];
            }
        }
        $name = ($template ? 'import-template' : 'catalogue-' . date('Y-m-d')) . '.' . $format;
        if ($format === 'xlsx') {
            $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
            XlsxWriter::write($tmp, CatalogWriter::COLUMNS, $rows, 'Products');
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $name . '"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
            @unlink($tmp);
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, CatalogWriter::COLUMNS, ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map([AdminEnquiryController::class, 'csvSafe'], $r), ';');
        }
        fclose($out);
        exit;
    }

    // ------------------------------------------------------------------ helpers

    /** Rows keyed by column name (upper case; "IMAGE 1" is accepted for "IMAGE 1 (MAIN)"). */
    private static function readRows(string $path, string $ext): array
    {
        if ($ext === 'xlsx') {
            $rows = XlsxReader::rows($path);
        } else {
            $fh = fopen($path, 'r');
            $first = (string)fgets($fh);
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
            $headers = str_getcsv(trim($first, "\r\n"), $delim);
            $rows = [];
            while (($r = fgetcsv($fh, 0, $delim)) !== false) {
                if ($r === [null]) {
                    continue;
                }
                $rows[] = array_combine($headers, array_pad(array_slice($r, 0, count($headers)), count($headers), ''));
            }
            fclose($fh);
        }
        $out = [];
        foreach ($rows as $r) {
            $row = [];
            foreach ($r as $k => $v) {
                $key = mb_strtoupper(trim((string)$k));
                if ($key === 'IMAGE 1' || $key === 'IMAGE 1 MAIN') {
                    $key = 'IMAGE 1 (MAIN)';
                }
                $row[$key] = is_string($v) ? trim($v) : $v;
            }
            $out[] = $row;
        }
        return $out;
    }

    /** Extracts only image files, safely (no paths outside the folder, size limit). */
    private static function extractZip(string $zipPath, string $dest): string
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('not a valid ZIP file');
        }
        mkdir($dest, 0775, true);
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            $name = str_replace('\\', '/', $st['name']);
            if (substr($name, -1) === '/' || strpos($name, '__MACOSX/') !== false || strpos($name, '..') !== false || $name[0] === '/'
                || !in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::IMAGE_EXT, true)) {
                continue;
            }
            $total += $st['size'];
            if ($total > self::MAX_ZIP_BYTES) {
                throw new RuntimeException('the images are larger than 800 MB in total');
            }
            $target = $dest . '/' . preg_replace('#[^A-Za-z0-9._/ \-]#', '_', $name);
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0775, true);
            }
            copy("zip://$zipPath#{$st['name']}", $target);
        }
        $zip->close();
        return $dest;
    }

    /** style no => [image paths] from an extracted ZIP: folder name = style no, or file name prefix "CE17735-1.png". */
    private static function zipImageMap(string $dir): array
    {
        $map = [];
        if (!is_dir($dir)) {
            return $map;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!in_array(strtolower($f->getExtension()), self::IMAGE_EXT, true)) {
                continue;
            }
            $folder = basename($f->getPath());
            $style = realpath($f->getPath()) !== realpath($dir) && preg_match('/^[A-Za-z0-9][A-Za-z0-9\-]+$/', $folder)
                ? strtoupper($folder)
                : strtoupper((string)preg_split('/[-_. ]/', $f->getBasename('.' . $f->getExtension()))[0]);
            $map[$style][] = $f->getPathname();
        }
        foreach ($map as &$files) {
            natsort($files);
            $files = array_values($files);
        }
        return $map;
    }

    /** Local file for an image source: ZIP path, this site's own uploads (no download), or a remote URL (downloaded). */
    private static function resolveImage(string $src): array
    {
        if (is_file($src)) {
            return [$src, false];
        }
        // an image of this website (e.g. from our own export): use the stored file instead of downloading it
        $host = parse_url($src, PHP_URL_HOST);
        $path = (string)parse_url($src, PHP_URL_PATH);
        $ownHost = parse_url(absolute_url(), PHP_URL_HOST);
        if (($host === null || $host === $ownHost) && preg_match('#uploads/images/([0-9a-f]{2}/[0-9a-f]{32}-(?:large|medium|thumb)\.webp)$#', $path, $m)) {
            $file = APP_ROOT . '/uploads/images/' . $m[1];
            if (is_file($file)) {
                return [$file, false];
            }
        }
        return [CatalogWriter::downloadImage($src), true];
    }

    /** True when the style already has exactly these images (this site's own export → nothing to do). */
    private static function sameImages(int $productId, array $paths): bool
    {
        $current = array_column(Database::all('SELECT i.path_large FROM product_images pi JOIN images i ON i.id = pi.image_id WHERE pi.product_id = ? ORDER BY pi.position', [$productId]), 'path_large');
        $incoming = array_map(fn($p) => str_replace('\\', '/', substr((string)realpath($p), strlen((string)realpath(APP_ROOT)) + 1)), array_values($paths));
        return $current === $incoming;
    }

    /** Removes the files of an unfinished import. */
    private static function cleanup(): void
    {
        $imp = $_SESSION['admin_import'] ?? null;
        unset($_SESSION['admin_import']);
        if (!$imp) {
            return;
        }
        foreach ([$imp['file'], $imp['json']] as $f) {
            if ($f && is_file($f)) {
                @unlink($f);
            }
        }
        if (!empty($imp['zip']) && is_dir($imp['zip'])) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($imp['zip'], FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) {
                $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
            }
            @rmdir($imp['zip']);
        }
    }
}
