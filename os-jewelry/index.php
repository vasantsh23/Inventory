<?php
/** Front controller: every page request comes here (see .htaccess). */
require __DIR__ . '/app/bootstrap.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

// gzip the HTML / JSON (works even when the server has no mod_deflate)
if (extension_loaded('zlib') && !ini_get('zlib.output_compression') && strpos((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false) {
    ini_set('zlib.output_compression', '1');
}

// security headers for every page served by the router
header('Content-Security-Policy: ' . implode('; ', array_filter([
    "default-src 'self'",
    "script-src 'self' 'nonce-" . csp_nonce() . "' https://cdn.jsdelivr.net",   // jsdelivr: optional 3D model viewer
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
    "font-src 'self' https://fonts.gstatic.com",
    "img-src 'self' data: blob: https://cdn.jsdelivr.net",                // jsdelivr: currency flags
    "media-src 'self' https:",
    "connect-src 'self'",
    "frame-ancestors 'self'",
    "form-action 'self'",
    "base-uri 'self'",
    "object-src 'none'",
    $https ? 'upgrade-insecure-requests' : null,
])));
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
header('Cross-Origin-Opener-Policy: same-origin');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name(config('session.name'));
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();

$router = new Router();
require __DIR__ . '/app/routes.php';

// Jewellery is for signed-in users of the main site: a visitor who is
// not logged in there goes to its login page, and back here afterwards
// (config main_site.require_login; see MainSiteNav::requireLogin()).
MainSiteNav::requireLogin();

try {
    $router->dispatch();
} catch (Throwable $e) {
    log_message('error', $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if (config('app.env') === 'local') {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        echo 'Something went wrong. Please try again later.';
    }
}
