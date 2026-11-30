<?php
/**
 * The shop's header and footer for the main inventory site
 * (includes/osj_chrome.php there), so every page of the site — Home,
 * Diamond Search, Results … — has exactly the same header and footer
 * as the jewellery pages.
 *
 * POST /os-jewelry/chrome   body (JSON): {"nav": [...], "user": {...}, "login_url": "...", "page": "/path"}
 *   -> {"head": "<link …>", "header": "<div class=\"osj-chrome\">…</div>", "footer": "<div class=\"osj-chrome\">…</div>"}
 *
 * The markup is the shop's own header / footer partials; the styles are
 * assets/css/chrome-scoped.css — the shop's header and footer styles,
 * all scoped under .osj-chrome so they can't change the rest of the page.
 */
final class ChromeController
{
    public function render(array $params = []): void
    {
        $in = json_decode((string)file_get_contents('php://input'), true);
        if (is_array($in)) {
            MainSiteNav::provide($in);
        }
        $GLOBALS['__chrome_embed'] = true; // partials: links are absolute site paths, no "is-current" for shop pages

        $head = '<link rel="preconnect" href="https://fonts.googleapis.com">'
              . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
              . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&amp;display=swap">'
              . '<link rel="stylesheet" href="' . e(asset('assets/css/chrome-scoped.css')) . '">';
        $header = View::capture('partials/header');
        $footer = View::capture('partials/footer');

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex');
        echo json_encode([
            'head'   => $head,
            'header' => '<div class="osj-chrome">' . $header . '</div>',
            'footer' => '<div class="osj-chrome">' . $footer . '</div>',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
