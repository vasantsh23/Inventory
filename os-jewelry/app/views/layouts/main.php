<?php
/**
 * Storefront layout (Orion Snow design based on the demo product page and evlovve.com).
 * Variables: $title, $meta_description, $canonical, $og_image, $og_type, $robots, $schema (JSON-LD list),
 *            $preload_image (LCP image), $body_class, $content
 */
$siteName = setting('site_name', config('app.name'));
$pageTitle = isset($title) && $title !== '' ? $title . ' | ' . $siteName : $siteName . ' – Fine Diamond Jewellery';
$metaDesc = $meta_description ?? 'Orion Snow fine diamond jewellery in 10K, 14K and 18K yellow, white and rose gold. Rings, earrings, pendants, bracelets and necklaces – send us an enquiry.';
$canonicalUrl = $canonical ?? absolute_url(Router::currentPath());
$ogImage = $og_image ?? absolute_url('assets/seo/CE17735-share.jpg');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="robots" content="<?= !config('app.indexable') ? 'noindex, nofollow' : (($robots ?? '') === 'noindex' ? 'noindex, follow' : 'index, follow, max-image-preview:large') ?>">
<link rel="canonical" href="<?= e($canonicalUrl) ?>">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:type" content="<?= e($og_type ?? 'website') ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:url" content="<?= e($canonicalUrl) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:locale" content="en_GB">
<meta name="twitter:card" content="summary_large_image">
<?php if (!empty($preload_image)): ?><link rel="preload" as="image" href="<?= e($preload_image) ?>" fetchpriority="high"><?php endif; ?>
<link rel="icon" href="<?= e(url('assets/brand/orion-snow-favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" href="<?= e(url('assets/brand/orion-snow-favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('assets/brand/orion-snow-apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('site.webmanifest')) ?>">
<meta name="theme-color" content="#0B4195">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/store.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/responsive.css')) ?>">
<?= Seo::render($schema ?? []) ?>
<?= $head_extra ?? '' ?>
</head>
<body class="<?= e($body_class ?? '') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?= View::capture('partials/header') ?>
<main id="main"><?= $content ?></main>
<?= View::capture('partials/footer') ?>
<?= View::capture('partials/enquiry-fab') ?>
<script nonce="<?= e(csp_nonce()) ?>">window.STORE = <?= json_encode(['base' => base_path(), 'enquiryUrl' => url('enquiry'),
    'currency' => Pricing::currencyInfo() + ['rate' => Pricing::rate()]], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(asset('assets/js/store.js')) ?>" defer></script>
<?= $foot_extra ?? '' ?>
</body>
</html>
