<?php
declare(strict_types=1);
// $setup is already populated by header.php, which is always included first.
$setup = $setup ?? (function_exists('get_setup') ? (get_setup() ?? []) : []);
// Optional: a page can set $footerExtraRight (pre-escaped HTML) before
// requiring this file to add a right-aligned block inside the footer
// — currently only Diamond Search uses this, for its "data last
// updated" info (see includes/functions.php's get_latest_upload_log()).
// Every other page renders exactly as before, unchanged.
$footerExtraRight = $footerExtraRight ?? '';
?>
</main>
<?php // A page that shows the copyright line itself (Diamond Search puts it
      // in its blue band) sets $hideFooterBar = true. ?>
<?php $footerCopyOnly = true; ?>
<?php // With the shop's footer (includes/osj_chrome.php) every page shows it,
      // also those that hide the site's own footer bar.
      require_once __DIR__ . '/osj_chrome.php'; ?>
<?php if (empty($hideFooterBar) || osj_chrome() !== null) { require __DIR__ . '/partials/footer_bar.php'; } ?>
</body>
</html>
