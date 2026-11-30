<?php
/**
 * includes/partials/header_bar.php
 * The site header. Normally the shop's header (os-jewelry, see
 * includes/osj_chrome.php); otherwise this bar: (logo, company name, the header buttons from the
 * `buttons` table, signed-in user). Shared by every inventory page (via
 * includes/header.php) and the website pages — Home, About, Contact —
 * (via site/bootstrap.php), so both always look the same.
 */
declare(strict_types=1);

// The shop's header (os-jewelry) on every page — see includes/osj_chrome.php.
// Falls back to the site's own header below if the shop can't be reached.
require_once __DIR__ . '/../osj_chrome.php';
if (($osjChrome = osj_chrome()) !== null) {
    echo $osjChrome['head'], "\n", $osjChrome['header'], "\n";
    echo '<script src="' . e(asset_url_versioned('/assets/js/osj-chrome.js')) . '" defer></script>', "\n";
    return;
}

$hbSetup = function_exists('get_setup') ? (get_setup() ?? []) : [];
$hbCompany = $hbSetup['company'] ?? APP_NAME;
$hbLogoPath = get_logo_path();
// A stored "/assets/…" path gets BASE_URL in front; an absolute http(s)
// URL (e.g. a CDN link) is used as-is.
$hbLogoUrl = preg_match('#^https?://#i', $hbLogoPath) ? $hbLogoPath : asset_url($hbLogoPath);
?>
<header class="site-header">
    <div class="brand">
        <img src="<?= e($hbLogoUrl) ?>" alt="<?= e($hbCompany) ?> logo" class="logo">
        <span class="company-name"><?= e($hbCompany) ?></span>
    </div>
    <nav class="main-nav">
        <ul>
            <?php // Buttons come from the `buttons` table (Admin → Manage Tables → Header Buttons) ?>
            <?= render_header_buttons() ?>
            <?php if (is_logged_in()): ?>
                <li class="nav-account">
                    Signed in as <?= e(current_user()['username']) ?>
                    &middot; <a href="<?= e(asset_url('/logout.php')) ?>">Log out</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
