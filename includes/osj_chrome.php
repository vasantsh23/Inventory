<?php
/**
 * includes/osj_chrome.php — the site header and footer come from the
 * os-jewelry shop (/os-jewelry/), so every page of the site — Home,
 * Diamond Search, Results, View Cart … — has exactly the same header and
 * footer as the jewellery pages: gold price / Collections / account in the
 * top bar, the header buttons (Home, the JEWELRY mega menu, Inventory,
 * Contact Us, About Us — from Admin → Manage Tables → Header Buttons),
 * the logo in the middle, currency and enquiry list on the right.
 *
 * The shop renders them (POST /os-jewelry/chrome) from the header buttons
 * and login sent here; its styles come scoped under .osj-chrome
 * (os-jewelry/assets/css/chrome-scoped.css). If the shop can't be
 * reached, osj_chrome() returns null and header_bar.php / footer_bar.php
 * show the site's own header and footer, so a page never breaks.
 *
 * Settings (config/config.php may define them first):
 *   OSJ_CHROME_ENABLED  true/false
 *   OSJ_BASE            the shop's folder, default '/os-jewelry'
 */
declare(strict_types=1);

if (!defined('OSJ_CHROME_ENABLED')) {
    define('OSJ_CHROME_ENABLED', true);
}
if (!defined('OSJ_BASE')) {
    define('OSJ_BASE', '/os-jewelry');
}

/** Header buttons + login, as sent to the shop (and served by site/nav.php). */
function osj_nav_payload(): array
{
    $nav = [];
    foreach (get_header_buttons() as $b) {
        $nav[] = ['label' => $b['label'], 'url' => $b['url'], 'current' => $b['current']];
    }
    $user = null;
    if (is_logged_in()) {
        $user = ['name' => (string)(current_user()['username'] ?? ''), 'logout_url' => asset_url('/logout.php')];
    }
    return ['nav' => $nav, 'user' => $user, 'login_url' => asset_url('/login.php')];
}

/** ['head','header','footer'] from the shop, or null (then the site's own bars are used). */
function osj_chrome(): ?array
{
    static $parts = false;
    if ($parts !== false) {
        return $parts;
    }
    $parts = null;
    if (!OSJ_CHROME_ENABLED || !function_exists('curl_init')) {
        return null;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = preg_replace('/[^A-Za-z0-9.:\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return null;
    }
    $url = ($https ? 'https' : 'http') . '://' . $host . rtrim(OSJ_BASE, '/') . '/chrome';

    $payload = osj_nav_payload() + ['page' => (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH)];
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    // the visitor's shop session: their display currency and enquiry list count
    if (isset($_COOKIE['orionsnow_session']) && preg_match('/^[A-Za-z0-9,\-]{1,128}$/', (string)$_COOKIE['orionsnow_session'])) {
        $headers[] = 'Cookie: orionsnow_session=' . $_COOKIE['orionsnow_session'];
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_USERAGENT      => 'inventory/osj-chrome',
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($body === false || $status !== 200) {
        error_log("osj_chrome: shop header not loaded from $url (HTTP $status) $error");
        return null;
    }
    $data = json_decode((string)$body, true);
    if (!is_array($data) || !is_string($data['header'] ?? null) || $data['header'] === '') {
        error_log("osj_chrome: unexpected reply from $url");
        return null;
    }
    return $parts = [
        'head'   => (string)($data['head'] ?? ''),
        'header' => (string)$data['header'],
        'footer' => (string)($data['footer'] ?? ''),
    ];
}
