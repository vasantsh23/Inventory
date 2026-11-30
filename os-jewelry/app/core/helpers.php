<?php
/** Global helper functions. */

/** Read a config value with dot notation: config('postmark.token'). */
function config(string $key, $default = null)
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML-escape. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Base path of the site, e.g. '' or '/webmaken/shopify-price-markup/sample-php'. */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($dir, '/');
    }
    return $base;
}

/** Site-relative URL for a path: url('jewellery/rings'). */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return base_path() . '/' . $path;
}

/** Absolute URL (for canonical / Open Graph / e-mails). */
function absolute_url(string $path = ''): string
{
    $base = rtrim((string)config('app.base_url'), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $base . '/' . ltrim($path, '/');
}

/** URL of a static asset with cache-busting by file time. */
function asset(string $path): string
{
    $file = __DIR__ . '/../../' . ltrim($path, '/');
    $v = is_file($file) ? '?v=' . filemtime($file) : '';
    return url($path) . $v;
}

/** URL-safe slug. */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = str_replace(['&', '+', '/'], [' and ', ' plus ', ' '], $text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

/** Title-case a catalogue value: 'EMERALD' -> 'Emerald', 'PUSH BACK' -> 'Push Back'. */
function title_case(?string $text): string
{
    if ($text === null || $text === '') {
        return '';
    }
    return ucwords(strtolower($text));
}

function redirect(string $path, int $status = 302): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)), true, $status);
    exit;
}

/** Read a setting from the settings table (cached per request). */
function setting(string $key, $default = null)
{
    if (!isset($GLOBALS['__settings'])) {
        $GLOBALS['__settings'] = [];
        try {
            foreach (Database::pdo()->query('SELECT key, value FROM settings') as $row) {
                $GLOBALS['__settings'][$row['key']] = $row['value'];
            }
        } catch (Throwable $e) {
            // table may not exist yet (before install)
        }
    }
    return $GLOBALS['__settings'][$key] ?? $default;
}

/** Save a setting (insert or update) and refresh the per-request cache. */
function setting_save(string $key, $value): void
{
    Database::run('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value', [$key, (string)$value]);
    setting($key);                       // make sure the cache is loaded
    $GLOBALS['__settings'][$key] = (string)$value;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function log_message(string $channel, string $message): void
{
    $dir = __DIR__ . '/../../storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents("$dir/$channel-" . date('Y-m-d') . '.log', '[' . now() . "] $message\n", FILE_APPEND);
}

/** Per-request nonce for inline <script> tags (Content-Security-Policy). */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
}
