<?php
/**
 * site/nav.php — the header buttons (Admin → Manage Tables → Header
 * Buttons) and the visitor's login, as JSON, for the os-jewelry shop's
 * header (os-jewelry/app/services/MainSiteNav.php), so the shop shows the
 * same menu as the rest of the site.
 *
 *   GET /site/nav.php?page=/os-jewelry/jewellery
 *   -> {"nav":[{"label":"Home","url":"/index.php","current":false}, …],
 *       "user":{"name":"kushal","logout_url":"/logout.php"} | null,
 *       "login_url":"/login.php"}
 * ?page= is the visitor's real page (marks the current button).
 */
declare(strict_types=1);

$page = (string)($_GET['page'] ?? '');
if ($page !== '' && $page[0] === '/' && !str_starts_with($page, '//') && strlen($page) <= 500 && !preg_match('/[\s<>"\\\\]/', $page)) {
    $_SERVER['REQUEST_URI'] = $page;
}
require_once __DIR__ . '/../includes/auth.php';      // config, db, session, functions
require_once __DIR__ . '/../includes/osj_chrome.php'; // osj_nav_payload()

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
echo json_encode(osj_nav_payload(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
