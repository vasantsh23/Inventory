<?php
/** Admin enquiries: list with filters, detail with status / internal notes, re-send e-mail, delete, CSV export. */
final class AdminEnquiryController
{
    public const STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'replied' => 'Replied', 'closed' => 'Closed'];
    public const TYPES = ['list' => 'Enquiry list', 'question' => 'Question', 'appointment' => 'Appointment'];
    private const PER_PAGE = 30;

    public static function statusBadge(string $status): string
    {
        $cls = ['new' => 'new', 'in_progress' => 'warn', 'replied' => 'ok', 'closed' => 'off'][$status] ?? 'off';
        return '<span class="adm-badge adm-badge--' . $cls . '">' . e(self::STATUSES[$status] ?? $status) . '</span>';
    }

    /** WHERE clause from the list filters (shared by the list and the CSV export). */
    private static function filters(): array
    {
        $where = ['1 = 1'];
        $params = [];
        $status = Admin::q('status');
        $type = Admin::q('type');
        $q = Admin::q('q');
        $from = Admin::q('from');
        $to = Admin::q('to');
        if (isset(self::STATUSES[$status])) {
            $where[] = 'e.status = ?';
            $params[] = $status;
        }
        if (isset(self::TYPES[$type])) {
            $where[] = 'e.type = ?';
            $params[] = $type;
        }
        if (Admin::q('mail') === 'failed') {
            $where[] = "e.mail_status = 'failed'";
        }
        if ($q !== '') {
            $where[] = '(e.reference LIKE ? OR e.name LIKE ? OR e.email LIKE ? OR e.phone LIKE ? OR e.message LIKE ?
                         OR EXISTS (SELECT 1 FROM enquiry_items i WHERE i.enquiry_id = e.id AND i.style_no LIKE ?))';
            array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%", '%' . strtoupper($q) . '%');
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'e.created_at >= ?';
            $params[] = "$from 00:00:00";
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'e.created_at <= ?';
            $params[] = "$to 23:59:59";
        }
        return [implode(' AND ', $where), $params, compact('status', 'type', 'q', 'from', 'to')];
    }

    public function index(array $p): void
    {
        Admin::user();
        [$where, $params, $f] = self::filters();
        $page = max(1, (int)Admin::q('page', '1'));
        $total = (int)Database::value("SELECT COUNT(*) FROM enquiries e WHERE $where", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $rows = Database::all("SELECT e.*, (SELECT COUNT(*) FROM enquiry_items i WHERE i.enquiry_id = e.id) AS items,
                                      (SELECT SUM(quantity) FROM enquiry_items i WHERE i.enquiry_id = e.id) AS pieces
                               FROM enquiries e WHERE $where ORDER BY e.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE), $params);
        $counts = [];
        foreach (Database::all('SELECT status, COUNT(*) n FROM enquiries GROUP BY status') as $r) {
            $counts[$r['status']] = (int)$r['n'];
        }
        $export = '<a class="adm-btn" href="' . e(url('admin/enquiries/export') . ($_GET ? '?' . http_build_query($_GET) : '')) . '">' . icon('download', 15) . ' Export CSV</a>';
        Admin::render('enquiries', ['title' => 'Enquiries', 'active' => 'enquiries', 'actions' => $export,
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'filters' => $f, 'counts' => $counts]);
    }

    public function show(array $p): void
    {
        Admin::user();
        $e = self::find((int)$p['id']);
        $items = Database::all('SELECT i.*, p.design_id, p.deleted_at FROM enquiry_items i LEFT JOIN products p ON p.id = i.product_id WHERE i.enquiry_id = ? ORDER BY i.id', [$e['id']]);
        $mail = Database::all('SELECT * FROM mail_log WHERE enquiry_id = ? ORDER BY id', [$e['id']]);
        $reply = '<a class="adm-btn adm-btn--primary" href="mailto:' . e($e['email']) . '?subject=' . rawurlencode('Re: your enquiry ' . $e['reference']) . '">' . icon('mail', 15) . ' Reply by e-mail</a>';
        Admin::render('enquiry', ['title' => $e['reference'], 'active' => 'enquiries', 'crumbs' => [['Enquiries', 'admin/enquiries']],
            'actions' => $reply, 'e' => $e, 'items' => $items, 'mail' => $mail]);
    }

    public function update(array $p): void
    {
        Admin::post();
        $e = self::find((int)$p['id']);
        $status = (string)($_POST['status'] ?? $e['status']);
        if (!isset(self::STATUSES[$status])) {
            $status = $e['status'];
        }
        $notes = mb_substr(trim((string)($_POST['admin_notes'] ?? '')), 0, 5000);
        Database::run('UPDATE enquiries SET status = ?, admin_notes = ?, updated_at = ? WHERE id = ?', [$status, $notes ?: null, now(), $e['id']]);
        Admin::flash('success', 'Enquiry updated.');
        redirect('admin/enquiries/' . $e['id'], 303);
    }

    public function resend(array $p): void
    {
        Admin::post();
        $e = self::find((int)$p['id']);
        $r = EnquiryService::resend((int)$e['id']);
        if ($r['status'] === 'sent') {
            Admin::flash('success', 'The enquiry e-mail was sent again.');
        } elseif ($r['status'] === 'saved') {
            Admin::flash('info', 'Postmark is not configured, so the e-mail was saved in storage/mail/ again.');
        } else {
            Admin::flash('error', 'Sending failed: ' . $r['detail']);
        }
        redirect('admin/enquiries/' . $e['id'], 303);
    }

    public function delete(array $p): void
    {
        Admin::post();
        $e = self::find((int)$p['id']);
        Database::run('DELETE FROM mail_log WHERE enquiry_id = ?', [$e['id']]);
        Database::run('DELETE FROM enquiries WHERE id = ?', [$e['id']]);   // items are removed by the foreign key
        Admin::flash('success', "Enquiry {$e['reference']} deleted.");
        redirect('admin/enquiries', 303);
    }

    public function export(array $p): void
    {
        Admin::user();
        [$where, $params] = self::filters();
        $rows = Database::all("SELECT e.*, i.style_no, i.title, i.metal_colour, i.karat, i.quality, i.quantity, i.note
                               FROM enquiries e LEFT JOIN enquiry_items i ON i.enquiry_id = e.id WHERE $where ORDER BY e.id DESC, i.id", $params);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");      // UTF-8 BOM so Excel shows accents correctly
        fputcsv($out, ['Reference', 'Date', 'Type', 'Status', 'Name', 'E-mail', 'Phone', 'Country', 'Contact by', 'Preferred date', 'Message',
                       'Style no.', 'Product', 'Metal', 'Karat', 'Diamond quality', 'Qty', 'Item note', 'Internal notes'], ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map([self::class, 'csvSafe'], [
                $r['reference'], $r['created_at'], self::TYPES[$r['type']] ?? $r['type'], self::STATUSES[$r['status']] ?? $r['status'],
                $r['name'], $r['email'], $r['phone'], $r['country'], EnquiryService::CONTACT_METHODS[$r['contact_method']] ?? $r['contact_method'],
                $r['preferred_date'], $r['message'], $r['style_no'], $r['title'], $r['metal_colour'], $r['karat'], $r['quality'], $r['quantity'], $r['note'], $r['admin_notes'],
            ]), ';');
        }
        fclose($out);
        exit;
    }

    /** Stops spreadsheet formula injection from visitor-typed text (=, +, -, @ at the start). */
    public static function csvSafe($v): string
    {
        $v = (string)$v;
        return $v !== '' && strpbrk($v[0], '=+-@') !== false && !is_numeric($v) ? "'" . $v : $v;
    }

    private static function find(int $id): array
    {
        $e = Database::one('SELECT * FROM enquiries WHERE id = ?', [$id]);
        if (!$e) {
            Router::notFound();
        }
        return $e;
    }
}
