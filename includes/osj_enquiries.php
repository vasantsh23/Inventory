<?php
/**
 * includes/osj_enquiries.php — jewellery enquiries from the os-jewelry shop
 * (sent from /os-jewelry/enquiry), shown read-only under Admin → Website →
 * Enquiries → Jewellery. They live in the shop's own SQLite database;
 * handle them (status, notes) in the shop admin, /os-jewelry/admin.
 */
declare(strict_types=1);

if (!defined('OSJ_DB_FILE')) {
    define('OSJ_DB_FILE', __DIR__ . '/../os-jewelry/storage/orionsnow.sqlite');
}

/** Read-only connection to the shop database, or a message why not. */
function osj_enquiry_db(?string &$problem = null): ?PDO
{
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $problem = 'PHP on this server has no SQLite driver (pdo_sqlite), which the jewellery shop needs.';
        return null;
    }
    if (!is_file(OSJ_DB_FILE)) {
        $problem = 'The jewellery shop database was not found (' . OSJ_DB_FILE . ').';
        return null;
    }
    try {
        $db = new PDO('sqlite:' . OSJ_DB_FILE, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $db->exec('PRAGMA query_only = 1');
        return $db;
    } catch (Throwable $e) {
        $problem = 'The jewellery shop database could not be opened: ' . $e->getMessage();
        return null;
    }
}

/** Number of jewellery enquiries (all statuses); null when the database can't be read. */
function osj_enquiry_count(): ?int
{
    $db = osj_enquiry_db();
    if (!$db) {
        return null;
    }
    try {
        return (int)$db->query('SELECT COUNT(*) FROM enquiries')->fetchColumn();
    } catch (Throwable $e) {
        return null;
    }
}

/** Newest jewellery enquiries with their pieces. */
function osj_enquiries(int $limit = 300, ?string &$problem = null): array
{
    $db = osj_enquiry_db($problem);
    if (!$db) {
        return [];
    }
    try {
        $rows = $db->query('SELECT * FROM enquiries ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit))->fetchAll();
        $items = $db->prepare('SELECT style_no, title, metal_colour, karat, quality, quantity, note FROM enquiry_items WHERE enquiry_id = ? ORDER BY id');
        foreach ($rows as &$r) {
            $items->execute([(int)$r['id']]);
            $r['items'] = $items->fetchAll();
        }
        unset($r);
        return $rows;
    } catch (Throwable $e) {
        $problem = 'The jewellery enquiries could not be read: ' . $e->getMessage();
        return [];
    }
}
