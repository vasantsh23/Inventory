<?php
/**
 * Admin layout: sidebar navigation + content. Variables: $title, $active (nav key), $content, $actions (optional HTML), $adminUser
 */
$siteName = setting('site_name', 'Orion Snow');
$newEnquiries = (int)Database::value("SELECT COUNT(*) FROM enquiries WHERE status = 'new'");
$trashCount = (int)Database::value('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL');
$nav = [
    'dashboard'  => ['admin', 'grid', 'Dashboard'],
    'products'   => ['admin/products', 'box', 'Products'],
    'media'      => ['admin/media', 'image', 'Media'],
    'import'     => ['admin/import', 'upload', 'Import / Export'],
    'trash'      => ['admin/trash', 'trash', 'Trash'],
    'categories' => ['admin/categories', 'list', 'Categories'],
    'enquiries'  => ['admin/enquiries', 'mail', 'Enquiries'],
    'pricing'    => ['admin/pricing', 'gold', 'Pricing'],
    'settings'   => ['admin/settings', 'settings', 'Settings'],
    'users'      => ['admin/users', 'users', 'Users'],
];
$active = $active ?? '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e(($title ?? 'Admin') . ' · ' . $siteName . ' admin') ?></title>
<link rel="icon" href="<?= e(url('assets/brand/orion-snow-favicon.ico')) ?>" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="adm">
<a class="skip-link" href="#admMain">Skip to content</a>
<aside class="adm-side" id="admSide">
  <a class="adm-side__logo" href="<?= e(url('admin')) ?>"><img src="<?= e(url('assets/brand/orion-snow-logo.png')) ?>" alt="<?= e($siteName) ?>" width="150" height="23"><span>Admin</span></a>
  <nav class="adm-nav" aria-label="Admin">
    <?php foreach ($nav as $key => [$href, $ico, $label]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
        <?= icon($ico, 18) ?><span><?= e($label) ?></span>
        <?php if ($key === 'enquiries' && $newEnquiries): ?><b class="adm-nav__badge"><?= $newEnquiries ?></b><?php endif; ?>
        <?php if ($key === 'trash' && $trashCount): ?><b class="adm-nav__badge adm-nav__badge--muted"><?= $trashCount ?></b><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="adm-side__foot">
    <a href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icon('external', 16) ?> View website</a>
    <a href="<?= e(url('admin/account')) ?>"<?= $active === 'account' ? ' class="is-active"' : '' ?>><?= icon('user', 16) ?> <?= e($adminUser['name'] ?: $adminUser['email']) ?></a>
    <form method="post" action="<?= e(url('admin/logout')) ?>"><?= Admin::field() ?><button type="submit"><?= icon('logout', 16) ?> Log out</button></form>
  </div>
</aside>
<div class="adm-shade" data-adm-close></div>

<div class="adm-main" id="admMain">
  <header class="adm-top">
    <button type="button" class="adm-top__menu" data-adm-menu aria-label="Open menu" aria-controls="admSide"><span></span><span></span><span></span></button>
    <div class="adm-top__title">
      <?php if (!empty($crumbs)): ?>
        <nav class="adm-crumbs" aria-label="Breadcrumb">
          <?php foreach ($crumbs as [$label, $href]): ?><a href="<?= e(url($href)) ?>"><?= e($label) ?></a><span>/</span><?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <h1><?= e($title ?? 'Admin') ?></h1>
    </div>
    <?php if (!empty($actions)): ?><div class="adm-top__actions"><?= $actions ?></div><?php endif; ?>
  </header>

  <?php foreach (Admin::flashes() as [$type, $msg]): ?>
    <div class="adm-flash adm-flash--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?><button type="button" data-flash-close aria-label="Dismiss"><?= icon('close', 14) ?></button></div>
  <?php endforeach; ?>

  <div class="adm-content"><?= $content ?></div>
</div>
<script nonce="<?= e(csp_nonce()) ?>">window.ADMIN = <?= json_encode(['base' => base_path(), 'csrf' => Admin::csrf()], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
