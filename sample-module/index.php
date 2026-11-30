<?php
/**
 * index.php — what opens when someone visits this folder's address
 * (e.g. https://test2610.site/sample-module/).
 *
 * It does not show the home page. Instead:
 *   - signed in      → straight to the start page (Diamond Jewellery)
 *   - not signed in  → the login screen, then on to the start page
 *
 * The home page itself is home.php (the "Home" menu link and the logo).
 * To open a different page first, change $startPage below, e.g.
 *   '/diamond-filter/inventory.php'  (Inventory)   or   '/home.php'  (home page).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/sample_auth.php';

$startPage = 'os-jewelry';   // Diamond Jewellery (the os-jewelry folder in the web root)

header('Cache-Control: no-store');
if ($startPage === '/home.php') {
    require __DIR__ . '/home.php';
    exit;
}
header('Location: ' . ($startPage === 'os-jewelry' ? main_app_url('/os-jewelry/jewellery') : sample_member_link($startPage)), true, 302);
exit;
