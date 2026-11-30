<?php
/**
 * Admin helpers: authentication, session timeout, CSRF protection, flash messages, rendering.
 * Every admin controller action starts with Admin::user() (pages) or Admin::post() (form posts).
 */
final class Admin
{
    public const TIMEOUT = 7200;              // log out after 2 h without activity
    private const MAX_FAILED = 5;             // failed logins per IP / e-mail …
    private const FAILED_WINDOW = 900;        // … within 15 minutes

    private static ?array $user = null;

    /** The logged-in admin, or redirect to the login page. */
    public static function user(): array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $id = (int)($_SESSION['admin_id'] ?? 0);
        $last = (int)($_SESSION['admin_last'] ?? 0);
        if ($id && time() - $last < self::TIMEOUT) {
            $u = Database::one('SELECT id, email, name, is_active, last_login_at FROM admin_users WHERE id = ? AND is_active = 1', [$id]);
            if ($u) {
                $_SESSION['admin_last'] = time();
                header('X-Robots-Tag: noindex, nofollow');
                header('Cache-Control: no-store');
                return self::$user = $u;
            }
        }
        $expired = $id > 0;
        unset($_SESSION['admin_id'], $_SESSION['admin_last']);
        if ($expired) {
            self::flash('info', 'You were logged out after a period of inactivity.');
        }
        $_SESSION['admin_after_login'] = Router::currentPath();
        redirect('admin/login');
    }

    /** For POST handlers: logged in + valid CSRF token. */
    public static function post(): array
    {
        $u = self::user();
        self::checkCsrf();
        return $u;
    }

    // ------------------------------------------------------------------ login

    public static function attempt(string $email, string $password): ?string
    {
        $email = mb_strtolower(trim($email));
        $ip = Spam::ip();
        $since = date('Y-m-d H:i:s', time() - self::FAILED_WINDOW);
        $failed = (int)Database::value('SELECT COUNT(*) FROM login_attempts WHERE (ip = ? OR email = ?) AND created_at > ?', [$ip, $email, $since]);
        if ($failed >= self::MAX_FAILED) {
            return 'Too many failed attempts. Please wait 15 minutes and try again.';
        }
        $u = Database::one('SELECT * FROM admin_users WHERE email = ?', [$email]);
        if (!$u || !$u['is_active'] || !password_verify($password, $u['password_hash'])) {
            Database::insert('login_attempts', ['ip' => $ip, 'email' => $email, 'created_at' => now()]);
            log_message('admin', "Failed login for $email from $ip");
            return 'E-mail or password is not correct.';
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Database::run('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$u['id'];
        $_SESSION['admin_last'] = time();
        unset($_SESSION['csrf']);
        Database::run('UPDATE admin_users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
        Database::run('DELETE FROM login_attempts WHERE email = ? OR created_at < ?', [$email, date('Y-m-d H:i:s', time() - 86400)]);
        log_message('admin', "Login {$u['email']} from $ip");
        return null;
    }

    public static function logout(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_last'], $_SESSION['csrf']);
        session_regenerate_id(true);
    }

    // ------------------------------------------------------------------ CSRF

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::csrf()) . '">';
    }

    public static function checkCsrf(): void
    {
        $sent = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($sent === '' || !hash_equals(self::csrf(), $sent)) {
            http_response_code(419);
            self::flash('error', 'The form expired. Please try again.');
            redirect(self::backPath());
        }
    }

    // ------------------------------------------------------------------ messages & helpers

    public static function flash(string $type, string $message): void
    {
        $_SESSION['admin_flash'][] = [$type, $message];
    }

    public static function flashes(): array
    {
        $f = $_SESSION['admin_flash'] ?? [];
        unset($_SESSION['admin_flash']);
        return $f;
    }

    public static function render(string $view, array $data = []): void
    {
        View::render('admin/' . $view, $data + ['adminUser' => self::$user], 'admin/layout');
    }

    /** Back to the page the form came from (same site only), else $fallback. */
    public static function back(string $fallback = 'admin'): void
    {
        redirect(self::backPath($fallback), 303);
    }

    private static function backPath(string $fallback = 'admin'): string
    {
        $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
            $path = (string)parse_url($ref, PHP_URL_PATH);
            $query = (string)parse_url($ref, PHP_URL_QUERY);
            $base = base_path();
            if ($base === '' || strpos($path, $base) === 0) {
                return ltrim(substr($path, strlen($base)), '/') . ($query !== '' ? '?' . $query : '');
            }
        }
        return $fallback;
    }

    /** Where a form wants to go back to (hidden "return" field), limited to admin paths of this site. */
    public static function returnTo(string $default): string
    {
        $r = (string)($_POST['return'] ?? '');
        return preg_match('#^admin(/[A-Za-z0-9_\-/]*)?(\?[A-Za-z0-9_=&\-]*)?(\#[A-Za-z0-9_\-]*)?$#', $r) ? $r : $default;
    }

    /** GET parameter as trimmed string (admin lists use query strings for filters). */
    public static function q(string $key, string $default = ''): string
    {
        $v = $_GET[$key] ?? $default;
        return is_string($v) ? trim($v) : $default;
    }

    /** Current admin URL with some query parameters replaced (for filters / pagination links). */
    public static function urlWith(array $params): string
    {
        $q = array_filter(array_merge($_GET, $params), fn($v) => $v !== '' && $v !== null);
        return url(Router::currentPath()) . ($q ? '?' . http_build_query($q) : '');
    }

    /** Validates an uploaded image; returns the temp path or throws with a readable message. */
    public static function uploadedImage(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed (code ' . ($file['error'] ?? '?') . ').');
        }
        if ($file['size'] > 20 * 1024 * 1024) {
            throw new RuntimeException($file['name'] . ' is larger than 20 MB.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true) || !@getimagesize($file['tmp_name'])) {
            throw new RuntimeException($file['name'] . ' is not a PNG, JPG, WebP or GIF image.');
        }
        return $file['tmp_name'];
    }

    /** Normalises $_FILES['x'] with multiple files into a list of single-file arrays. */
    public static function files(string $name): array
    {
        $f = $_FILES[$name] ?? null;
        if (!$f || !isset($f['name'])) {
            return [];
        }
        if (!is_array($f['name'])) {
            return $f['error'] === UPLOAD_ERR_NO_FILE ? [] : [$f];
        }
        $out = [];
        foreach ($f['name'] as $i => $n) {
            if ($f['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
            }
        }
        return $out;
    }
}
