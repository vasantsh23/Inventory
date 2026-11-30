<?php
/**
 * The main inventory site's header buttons (Home, Diamond Jewellery,
 * Inventory, Contact Us, About Us …) and the visitor's login there, so
 * the shop's header shows the same menu as every page of the site.
 *
 * Two ways in:
 *  - on the shop's own pages: fetched from the main site's
 *    /site/nav.php (forwarding the visitor's main-site login cookie);
 *  - when the main site asks the shop for its header (ChromeController),
 *    the main site sends this data along and it is given with provide().
 * Settings: config 'main_site' (app/config.php). Without it (main site
 * unreachable, or enabled = false) get() returns null and the header
 * shows the shop's original menu.
 *
 * get() = ['nav' => [['label','url','current','jewellery'], …],
 *          'user' => ['name','logout_url'] | null, 'login_url' => string]
 */
final class MainSiteNav
{
    /** @var array|null|false */
    private static $data = false;

    public static function provide(array $data): void
    {
        self::$data = self::clean($data);
    }

    public static function get(): ?array
    {
        if (self::$data !== false) {
            return self::$data;
        }
        self::$data = null;
        if (!config('main_site.enabled', true) || !function_exists('curl_init')) {
            return null;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host = preg_replace('/[^A-Za-z0-9.:\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
        $url = (string)config('main_site.nav_url', '');
        if ($url === '') {
            if ($host === '') {
                return null;
            }
            $url = ($https ? 'https' : 'http') . '://' . $host . '/site/nav.php';
        }
        $page = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'page=' . rawurlencode($page);

        $headers = ['Accept: application/json'];
        $cookie = (string)config('main_site.cookie', 'IMS_SESSID');
        if ($cookie !== '' && isset($_COOKIE[$cookie]) && preg_match('/^[A-Za-z0-9,\-]{1,128}$/', (string)$_COOKIE[$cookie])) {
            $headers[] = 'Cookie: ' . $cookie . '=' . $_COOKIE[$cookie];
        }
        $verify = (bool)config('main_site.verify_ssl', true);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => max(1, (int)config('main_site.timeout', 3)),
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => $verify,
            CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            CURLOPT_USERAGENT      => 'os-jewelry/main-site-nav',
        ]);
        $body = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false || $status !== 200) {
            log_message('error', "Main site menu not loaded from $url (HTTP $status) $error");
            return null;
        }
        $data = json_decode((string)$body, true);
        return self::$data = is_array($data) ? self::clean($data) : null;
    }

    /** Only well-formed items; links must be site paths or http(s). */
    private static function clean(array $data): ?array
    {
        $okUrl = static fn(string $u): bool => (bool)preg_match('#^(/(?!/)|https?://)[^\s<>"\'`]*$#i', $u);
        $nav = [];
        foreach ((array)($data['nav'] ?? []) as $item) {
            $label = trim((string)($item['label'] ?? ''));
            $url = trim((string)($item['url'] ?? ''));
            if ($label === '' || !$okUrl($url)) {
                continue;
            }
            $nav[] = [
                'label'     => mb_substr($label, 0, 40),
                'url'       => $url,
                'current'   => !empty($item['current']),
                'jewellery' => stripos($url, base_path() !== '' ? base_path() : '/os-jewelry') !== false,
            ];
        }
        if ($nav === []) {
            return null;
        }
        $user = null;
        if (is_array($data['user'] ?? null) && trim((string)($data['user']['name'] ?? '')) !== '') {
            $logout = (string)($data['user']['logout_url'] ?? '');
            $user = ['name' => mb_substr(trim((string)$data['user']['name']), 0, 60), 'logout_url' => $okUrl($logout) ? $logout : '/logout.php'];
        }
        $login = (string)($data['login_url'] ?? '/login.php');
        return ['nav' => $nav, 'user' => $user, 'login_url' => $okUrl($login) ? $login : '/login.php'];
    }

    /**
     * Shop pages only for visitors signed in on the main site: anyone else
     * is sent to its login page with ?next= this page, so they come back
     * here after logging in. Not for the shop's own admin (/admin…), the
     * header/footer service for the main site (/chrome) or the JSON API.
     * If the main site can't be reached the page is shown (a broken link
     * between the two must not lock everyone out).
     */
    public static function requireLogin(): void
    {
        if (!config('main_site.require_login', true)) {
            return;
        }
        $path = Router::currentPath();
        if ($path === 'chrome' || preg_match('#^(admin|api)(/|$)#', $path)) {
            return;
        }
        $nav = self::get();
        if ($nav === null || $nav['user'] !== null) {
            return;
        }
        $here = (string)($_SERVER['REQUEST_URI'] ?? '/');
        if ($here === '' || $here[0] !== '/' || strpos($here, '//') === 0) {
            $here = base_path() . '/';
        }
        header('Cache-Control: no-store');
        header('Location: ' . self::loginUrl($nav['login_url'], $here), true, 302);
        exit;
    }

    /** The main site's login page, returning to $next afterwards. */
    public static function loginUrl(string $login, string $next): string
    {
        return $login . (strpos($login, '?') === false ? '?' : '&') . 'next=' . rawurlencode($next);
    }
}
