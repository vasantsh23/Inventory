<?php
require __DIR__ . '/includes/data.php';
require __DIR__ . '/includes/pricing.php';
require __DIR__ . '/includes/icons.php';
require __DIR__ . '/includes/seo.php';

$variants = build_variants($product, $colours, $karats, $pricing);
$product['meta_description'] = str_replace('{from}', money(min(array_column($variants, 'price'))), $product['meta_description']);

// Selected variant from ?variant= (id), default = first (Yellow Gold 18K)
$sel = $variants[0];
if (isset($_GET['variant'])) {
    foreach ($variants as $v) {
        if ((string)$v['id'] === (string)$_GET['variant']) { $sel = $v; }
    }
}
$goldOz = $pricing['gold_price_24k'] * 31.1035;
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$ct = fn($v) => number_format($v, 2, '.', '');
$stockPct = max(4, min(100, round($product['stock'] / $product['stock_max'] * 100)));
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= render_seo($store, $product, $variants, $seo) ?>
<link rel="manifest" href="site.webmanifest">
<link rel="preload" as="image" href="<?= $h($product['images'][0]['src']) ?>" fetchpriority="high">
<link rel="icon" href="assets/brand/orion-snow-favicon.ico" sizes="any">
<link rel="icon" type="image/png" href="assets/brand/orion-snow-favicon.png">
<link rel="apple-touch-icon" href="assets/brand/orion-snow-apple-touch-icon.png">
<meta name="theme-color" content="#0B4195">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&family=Cormorant+Garamond:wght@500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=12">
</head>
<body>

<!-- ============ TOP BAR ============ -->
<div class="topbar">
  <div class="container topbar__inner">
    <div class="topbar__left">Book a virtual appointment with our jewelry experts. <a href="#" data-modal-open="appointment">Book Your Appointment</a></div>
    <div class="topbar__right">
      <span class="topbar__gold"><?= icon('gold', 16) ?> Gold: <?= number_format($goldOz, 2, '.', ',') ?> /oz</span>
      <a href="#">Orders</a>
      <a href="#">Profile</a>
      <span class="topbar__country"><span class="flag flag--be"></span><?= $h($store['country']) ?> <?= icon('chev-down', 14) ?></span>
    </div>
  </div>
</div>

<!-- ============ HEADER ============ -->
<header class="header" id="header">
  <div class="container header__inner">
    <button class="header__burger" aria-label="Menu" data-drawer-open="menu"><span></span><span></span><span></span></button>
    <nav class="header__nav">
      <a href="#" class="has-sub">JEWELRY <?= icon('chev-down', 14) ?></a>
      <a href="#">About Us</a>
      <a href="#">Contact</a>
      <a href="#" class="has-sub">Know More <?= icon('chev-down', 14) ?></a>
    </nav>
    <a href="index.php" class="logo" aria-label="<?= $h($store['name']) ?> home">
      <img src="<?= $h($store['logo']) ?>" alt="<?= $h($store['name']) ?>" width="222" height="34">
    </a>
    <div class="header__actions">
      <label class="search-pill"><?= icon('search', 18) ?><input type="search" placeholder="I'm looking for…"></label>
      <a href="#" class="hicon hide-sm" aria-label="Account"><?= icon('user', 21) ?></a>
      <a href="#" class="hicon" aria-label="Wishlist"><?= icon('heart', 21) ?><span class="badge" id="wishCount">0</span></a>
      <a href="#" class="hicon" aria-label="Cart" data-drawer-open="cart"><?= icon('bag', 21) ?><span class="badge" id="cartCount">0</span></a>
    </div>
  </div>
</header>

<main>
<!-- ============ BREADCRUMB ============ -->
<div class="container breadcrumb">
  <div><a href="#">Home</a><span class="sep">•</span><span class="current"><?= $h($product['title']) ?></span></div>
  <div class="breadcrumb__nav">
    <a href="#" aria-label="Previous product"><?= icon('chev-left', 16) ?></a>
    <a href="#" aria-label="Back to collection"><?= icon('grid', 16) ?></a>
    <a href="#" aria-label="Next product"><?= icon('chev-right', 16) ?></a>
  </div>
</div>

<!-- ============ PRODUCT ============ -->
<section class="container product" id="product">
  <!-- Gallery -->
  <div class="gallery">
    <div class="gallery__thumbs">
      <?php foreach ($product['images'] as $i => $m): ?>
        <button class="thumb<?= $i === 0 ? ' is-active' : '' ?><?= $m['type'] === '360' ? ' thumb--360' : '' ?><?= $m['type'] === 'video' ? ' thumb--video' : '' ?>" data-index="<?= $i ?>" aria-label="<?= $h($m['alt']) ?>">
          <?php if ($m['type'] === '360'): ?>
            <span class="thumb360">360°</span>
          <?php elseif ($m['type'] === 'video'): ?>
            <img src="<?= $h($m['poster']) ?>" alt="" data-tint><span class="thumb__play"><?= icon('play', 10) ?></span>
          <?php else: ?>
            <img src="<?= $h($m['thumb'] ?? $m['src']) ?>" alt="" width="52" height="52" data-tint>
          <?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>
    <div class="gallery__main">
      <?php foreach ($product['images'] as $i => $m): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?><?= $m['type'] === '360' ? ' slide--360' : '' ?>" data-index="<?= $i ?>">
          <?php if ($m['type'] === '360' && $m['view']['mode'] === 'model'): ?>
            <model-viewer class="viewer3d" src="<?= $h($m['view']['src']) ?>" alt="<?= $h($product['title']) ?> 3D model" camera-controls auto-rotate auto-rotate-delay="0" rotation-per-second="20deg" interaction-prompt="auto" shadow-intensity="0.6" exposure="1.1" environment-image="neutral" touch-action="pan-y"></model-viewer>
            <span class="viewer360__hint">Drag to rotate</span>
          <?php elseif ($m['type'] === '360'): ?>
            <div class="viewer360" data-viewer360='<?= $h(json_encode($m['view']['sets'], JSON_UNESCAPED_SLASHES)) ?>' tabindex="0" role="img" aria-label="360° view of <?= $h($product['title']) ?>. Drag or use the arrow keys to rotate.">
              <canvas class="viewer360__canvas" data-tint></canvas>
              <div class="viewer360__loader"><span class="viewer360__pct">0%</span><span class="viewer360__bar"><i></i></span></div>
              <span class="viewer360__hint"><?= icon('chev-left', 14) ?> Drag to rotate <?= icon('chev-right', 14) ?></span>
              <button type="button" class="viewer360__play" aria-label="Pause rotation"></button>
            </div>
          <?php elseif ($m['type'] === 'video'): ?>
            <div class="gif-video" data-gif-video>
              <img class="gif-video__media" src="<?= $h($m['poster']) ?>" data-src="<?= $h($m['src']) ?>" data-poster="<?= $h($m['poster']) ?>" alt="<?= $h($m['alt']) ?>" data-tint>
              <button type="button" class="gif-video__btn" aria-label="Play video"><?= icon('play', 22) ?></button>
            </div>
          <?php else: ?>
            <img src="<?= $h($m['src']) ?>" alt="<?= $h($m['alt']) ?>" data-tint <?= !empty($m['width']) ? 'width="' . (int)$m['width'] . '" height="' . (int)$m['height'] . '"' : '' ?> <?= $i ? 'loading="lazy" decoding="async"' : 'fetchpriority="high"' ?>>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <button class="gallery__zoom" aria-label="Zoom" data-modal-open="zoom"><?= icon('expand', 18) ?></button>
    </div>
  </div>

  <!-- Info -->
  <div class="info">
    <div class="info__sticky">
      <h1 class="info__title"><?= $h($product['title']) ?></h1>

      <div class="info__price">
        <span class="price" id="price"><?= $h($sel['price_formatted']) ?></span>
        <span class="price__vat">(<?= $h($store['vat_label']) ?>)</span>
      </div>

      <!-- Color option -->
      <fieldset class="variant">
        <div class="variant__label">Color: <strong id="selColour"><?= $h($sel['colour']) ?> <?= $h($sel['karat']) ?></strong><span id="selGrams"> <?= $ct($sel['grams']) ?> Grams</span></div>
        <div class="swatches">
          <?php foreach ($variants as $v): ?>
            <label class="swatch<?= $v['id'] === $sel['id'] ? ' is-active' : '' ?>" data-tooltip="<?= $h($v['title']) ?>">
              <input type="radio" name="Color" value="<?= $h($v['title']) ?>" data-variant="<?= $v['id'] ?>" <?= $v['id'] === $sel['id'] ? 'checked' : '' ?>>
              <img src="<?= $h($v['swatch']) ?>" alt="<?= $h($v['title']) ?>" width="34" height="34">
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <div class="diamond-weight">Center Diamond Carats: <?= $ct($product['carats']) ?> ct<br>Total Carats: <?= $ct($product['total_carats']) ?> ct</div>

      <div class="more-options shape-options">
        <div class="more-options__title">Shape: <span class="more-options__value"><?= $h($product['shape']) ?></span></div>
        <div class="more-options__list">
          <?php foreach ($product['shape_options'] as $o): $isCur = $o['style'] === $product['style_no']; ?>
            <a href="?style=<?= $h($o['style']) ?>&amp;variant=<?= $sel['id'] ?>" class="more-option shape-option<?= $isCur ? ' is-active' : '' ?>" title="<?= $h($o['label'] . ' · ' . $o['style']) ?>" data-more-option<?= $isCur ? ' aria-current="page"' : '' ?>><span class="more-option__img shape-option__icon"><?= icon($o['icon'], 30) ?></span><span class="more-option__label"><?= $h($o['label']) ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="more-options">
        <div class="more-options__title">Style Type: <span class="more-options__value"><?= $h(ucwords($product['closure'])) ?></span></div>
        <div class="more-options__list">
          <?php foreach ($product['more_options'] as $o): $isCur = $o['style'] === $product['style_no']; ?>
            <a href="?style=<?= $h($o['style']) ?>&amp;variant=<?= $sel['id'] ?>" class="more-option<?= $isCur ? ' is-active' : '' ?>" title="<?= $h(ucwords($o['label']) . ' · ' . $o['style']) ?>" data-more-option<?= $isCur ? ' aria-current="page"' : '' ?>><span class="more-option__img"><img src="<?= $h($o['src']) ?>" alt="" data-tint></span><span class="more-option__label"><?= $h(ucwords($o['label'])) ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="pill-select" data-closure>
        <?= icon('pulse', 16) ?><span>CLOSURE: <?= strtoupper($h($product['closure'])) ?></span>
        <span class="pill-select__right">STYLE <?= $h($product['style_no']) ?></span>
      </div>

      <div class="info__links">
        <a href="#" data-modal-open="compare"><span class="ring-dot"></span>Compare colors</a>
        <a href="#" data-modal-open="ask"><?= icon('question', 17) ?>Ask a question</a>
        <a href="#" id="shareBtn"><?= icon('share', 17) ?>Share</a>
      </div>

      <ul class="meta">
        <li><span>Available:</span> <?= $product['stock'] > 0 ? 'Instock' : 'Out of stock' ?></li>
        <li><span>Style ID:</span> <?= $h($product['style_no']) ?></li>
        <li><span>Collections:</span> <?= $h(implode(', ', $product['collections'])) ?></li>
        <li><span>Type:</span> <?= $h($product['type']) ?></li>
        <li><span>SKU:</span> <span id="sku"><?= $h($sel['sku']) ?></span></li>
      </ul>

      <div class="stock">
        <p>Hurry up! Only <strong><?= (int)$product['stock'] ?></strong> items left in stock</p>
        <div class="stock__bar"><span style="width:<?= $stockPct ?>%"></span></div>
      </div>

      <div class="viewing"><span class="viewing__icon"><?= icon('eye', 14) ?></span><span><strong id="viewing"><?= (int)$product['viewing'] ?></strong> peoples are viewing this right now</span></div>

      <div class="buy">
        <div class="qty-label">Quantity</div>
        <div class="buy__row">
          <div class="qty">
            <button type="button" data-qty="-1" aria-label="Decrease"><?= icon('minus', 16) ?></button>
            <input type="number" id="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>" aria-label="Quantity">
            <button type="button" data-qty="1" aria-label="Increase"><?= icon('plus', 16) ?></button>
          </div>
          <button class="btn btn--dark" id="addToCart">Add to Cart</button>
          <button class="btn-round" id="wishBtn" aria-label="Add to wishlist"><?= icon('heart', 18) ?></button>
          <button class="btn-round" aria-label="Compare" data-modal-open="compare"><?= icon('compare', 18) ?></button>
        </div>
        <button class="btn btn--buy" id="buyNow">Buy it now</button>
        <button class="btn btn--outline" data-modal-open="appointment"><?= icon('calendar', 16) ?> Book your appointment</button>
      </div>

      <div class="delivery">
        <?php foreach ($delivery as $d): ?>
          <div class="delivery__row"><?= icon($d['icon'], 20) ?><span><?= $d['text'] ?></span></div>
        <?php endforeach; ?>
      </div>

      <div class="safe">
        <p>Guarantee Safe Checkout:</p>
        <div class="pay">
          <span class="pay__i pay--amex">AMEX</span><span class="pay__i pay--klarna">Klarna.</span><span class="pay__i pay--bc">Bancontact</span><span class="pay__i pay--mc"><i></i><i></i></span><span class="pay__i pay--ideal">iDEAL</span><span class="pay__i pay--visa">VISA</span><span class="pay__i pay--pp">PayPal</span>
        </div>
      </div>

      <div class="accordion">
        <details>
          <summary>Description <span class="acc-ico"></span></summary>
          <div class="accordion__body rte"><?= $product['description'] ?></div>
        </details>
        <details>
          <summary>Pairs well with <span class="acc-ico"></span></summary>
          <div class="accordion__body"><p><?= $h($product['pairs_with']) ?></p></div>
        </details>
      </div>
    </div>
  </div>
</section>

<!-- ============ SCROLLING TEXT ============ -->
<div class="marquee" aria-hidden="true">
  <div class="marquee__track">
    <?php for ($i = 0; $i < 6; $i++): foreach ($marquee as $m): ?>
      <span><?= $h($m) ?></span><span class="marquee__star">✦</span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- ============ FAQ ============ -->
<section class="container faq">
  <div class="faq__media"><img src="<?= $h($product['images'][0]['src']) ?>" alt="" width="1200" height="1200" loading="lazy" decoding="async"></div>
  <div class="faq__content">
    <h2>Frequently Asked Questions</h2>
    <?php foreach ($faq as $f): ?>
      <details class="faq__item">
        <summary><?= $h($f['q']) ?><span class="acc-ico"></span></summary>
        <p><?= $h($f['a']) ?></p>
      </details>
    <?php endforeach; ?>
    <a href="#" class="faq__link" data-modal-open="appointment">Book your appointment here.</a>
  </div>
</section>

<!-- ============ PEOPLE ALSO BOUGHT ============ -->
<section class="container products-row">
  <div class="section-head">
    <h2>People Also Bought</h2>
    <p>Here’s some of our most similar products people are buying. Click to discover trending style.</p>
  </div>
  <div class="cards">
    <?php
    $cards = [];
    $related = array_merge(array_column($product['shape_options'], 'style'), array_column($product['more_options'], 'style'));
    foreach (array_unique($related) as $sk) {
        if ($sk === $product['style_no'] || !$sk) { continue; }
        $sp = build_style($sk, $family, $shapes, $closures, $productBase);
        $from = calc_price($sp['gold_weight']['10K'], '10K', $sp['carats'], $pricing)['display'];
        $cards[] = ['style' => $sk, 'title' => $sp['title'], 'img' => $sp['images'][0]['src'], 'price' => $from, 'from' => true];
    }
    foreach ($cards as $c): ?>
      <a href="?style=<?= $h($c['style']) ?>" class="card">
        <div class="card__img"><img src="<?= $h($c['img']) ?>" alt="<?= $h($c['title']) ?>" width="1200" height="1200" loading="lazy" decoding="async"><span class="card__wish"><?= icon('heart', 16) ?></span></div>
        <div class="card__body">
          <span class="card__style"><?= $h($c['style']) ?></span>
          <span class="card__title"><?= $h($c['title']) ?></span>
          <span class="card__price"><?= $c['from'] ? 'From ' : '' ?><?= money($c['price']) ?></span>
          <span class="card__swatches"><?php foreach (['yellow-gold-18k','white-gold-18k','rose-gold-18k'] as $s): ?><img src="assets/color-variation/<?= $s ?>.png" alt=""><?php endforeach; ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ RECENTLY VIEWED ============ -->
<section class="container products-row">
  <div class="section-head">
    <h2>Recently Viewed</h2>
    <p>Explore your recently viewed items, blending quality and style for a refined living experience.</p>
  </div>
  <div class="cards">
    <a href="?style=<?= $h($product['style_no']) ?>" class="card">
      <div class="card__img"><img src="<?= $h($product['images'][0]['src']) ?>" alt="<?= $h($product['title']) ?>" width="1200" height="1200" loading="lazy" decoding="async"><span class="card__wish"><?= icon('heart', 16) ?></span></div>
      <div class="card__body">
        <span class="card__style"><?= $h($product['style_no']) ?></span>
        <span class="card__title"><?= $h($product['title']) ?></span>
        <span class="card__price">From <?= money($variants[2]['price']) ?></span>
      </div>
    </a>
  </div>
</section>
</main>

<!-- ============ FOOTER ============ -->
<footer class="footer">
  <div class="container footer__grid">
    <div class="footer__about">
      <a href="#" class="logo logo--footer" aria-label="<?= $h($store['name']) ?>"><img src="<?= $h($store['logo']) ?>" alt="<?= $h($store['name']) ?>" width="196" height="30"></a>
      <p>Fine gold jewellery with diamonds, crafted to be worn every day.</p>
      <p><?= icon('phone', 15) ?> <?= $h($store['phone']) ?></p>
      <p><?= icon('mail', 15) ?> <?= $h($store['email']) ?></p>
    </div>
    <div><h4>Customer Care</h4><a href="#">Contact</a><a href="#">FAQs</a><a href="#">Size Guide</a><a href="#">Warranty Policy</a></div>
    <div><h4>Legal</h4><a href="#">Privacy Policy</a><a href="#">Terms of Service</a><a href="#">Cookie Policy</a><a href="#">Shipping Policy</a><a href="#">Return &amp; Refund Policy</a></div>
    <div><h4>About</h4><a href="#">Our Story</a><a href="#">Look Book</a><a href="#">Diamond Shapes</a><a href="#">Videos and Experience</a></div>
    <div><h4>Jewellery</h4><a href="#">All Jewelry</a><a href="#">Bridal Jewelry</a><a href="#">Rings</a><a href="#">Necklace / Pendant</a><a href="#">Earring</a><a href="#">Bracelet</a></div>
    <div class="footer__news">
      <h4>A Little Luxury in Your Inbox.</h4>
      <p>Get 10% off your first order, plus exclusive updates on new collections, offers and more.</p>
      <form class="news" onsubmit="event.preventDefault(); this.querySelector('button').textContent='Subscribed ✓';">
        <input type="email" placeholder="Your email address" required><button class="btn btn--dark btn--sm">Subscribe</button>
      </form>
      <small>By subscribing, you agree to our Privacy Policy and Terms of Service.</small>
    </div>
  </div>
  <div class="container footer__bottom">
    <span class="topbar__country"><span class="flag flag--be"></span><?= $h($store['country']) ?></span>
    <span>© <?= $h($store['year']) ?> <?= $h($store['name']) ?>. All rights reserved.</span>
  </div>
</footer>

<!-- ============ FLOATING CONTACT ============ -->
<div class="float-contact">
  <a href="mailto:<?= $h($store['email']) ?>" aria-label="Email"><?= icon('mail', 15) ?></a>
  <a href="tel:<?= $h(str_replace(' ', '', $store['phone'])) ?>" aria-label="Phone"><?= icon('phone', 15) ?></a>
  <a href="#" aria-label="WhatsApp"><?= icon('chat', 15) ?></a>
  <a href="#" aria-label="Instagram"><?= icon('camera', 15) ?></a>
</div>

<!-- ============ STICKY ADD TO CART ============ -->
<div class="sticky-atc" id="stickyAtc">
  <div class="container sticky-atc__inner">
    <img src="<?= $h($product['images'][0]['thumb']) ?>" alt="" width="50" height="50" data-tint>
    <div class="sticky-atc__text">
      <span class="sticky-atc__style"><?= $h($product['style_no']) ?></span>
      <span class="sticky-atc__title"><?= $h($product['title']) ?></span>
    </div>
    <span class="sticky-atc__price" id="stickyPrice"><?= $h($sel['price_formatted']) ?></span>
    <select id="stickySelect" aria-label="Color">
      <?php foreach ($variants as $v): ?><option value="<?= $v['id'] ?>" <?= $v['id'] === $sel['id'] ? 'selected' : '' ?>><?= $h($v['title']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn--dark btn--sm" id="stickyAdd">Add to Cart</button>
  </div>
</div>

<!-- ============ CART DRAWER ============ -->
<div class="overlay" id="overlay"></div>
<aside class="drawer" id="cartDrawer" aria-label="Cart">
  <div class="drawer__head"><h3>Shopping Cart</h3><button data-close aria-label="Close"><?= icon('close', 20) ?></button></div>
  <div class="drawer__body" id="cartItems"></div>
  <div class="drawer__foot">
    <div class="drawer__total"><span>Subtotal</span><strong id="cartTotal">€0,00</strong></div>
    <small>Taxes included. Shipping calculated at checkout.</small>
    <button class="btn btn--dark">Check out</button>
  </div>
</aside>
<aside class="drawer drawer--left" id="menuDrawer" aria-label="Menu">
  <div class="drawer__head"><h3>Menu</h3><button data-close aria-label="Close"><?= icon('close', 20) ?></button></div>
  <nav class="drawer__nav"><a href="#">Jewelry</a><a href="#">About Us</a><a href="#">Contact</a><a href="#">Know More</a></nav>
</aside>

<!-- ============ MODALS ============ -->
<div class="modal" id="modal-zoom"><div class="modal__box modal__box--zoom"><button class="modal__close" data-close><?= icon('close', 22) ?></button><img src="<?= $h($product['images'][0]['zoom'] ?? $product['images'][0]['src']) ?>" alt="<?= $h($product['images'][0]['alt']) ?>" loading="lazy" data-tint></div></div>

<div class="modal" id="modal-compare"><div class="modal__box">
  <button class="modal__close" data-close><?= icon('close', 22) ?></button>
  <h3>Compare colors</h3>
  <table class="compare">
    <thead><tr><th>Color</th><th>Gold weight</th><th>SKU</th><th>Price</th></tr></thead>
    <tbody><?php foreach ($variants as $v): ?>
      <tr data-variant-row="<?= $v['id'] ?>"><td><img src="<?= $h($v['swatch']) ?>" alt=""><?= $h($v['title']) ?></td><td><?= $ct($v['grams']) ?> g</td><td><?= $h($v['sku']) ?></td><td><strong><?= $h($v['price_formatted']) ?></strong></td></tr>
    <?php endforeach; ?></tbody>
  </table>
</div></div>

<div class="modal" id="modal-ask"><div class="modal__box">
  <button class="modal__close" data-close><?= icon('close', 22) ?></button>
  <h3>Ask a question</h3>
  <form class="form" onsubmit="event.preventDefault(); this.innerHTML='<p>Thank you! We will get back to you shortly.</p>';">
    <input type="text" placeholder="Your name" required>
    <input type="email" placeholder="Your email" required>
    <textarea rows="4" placeholder="Your question about <?= $h($product['style_no']) ?>" required></textarea>
    <button class="btn btn--dark">Send</button>
  </form>
</div></div>

<div class="modal" id="modal-appointment"><div class="modal__box">
  <button class="modal__close" data-close><?= icon('close', 22) ?></button>
  <h3>Book your appointment</h3>
  <form class="form" onsubmit="event.preventDefault(); this.innerHTML='<p>Thank you! Your appointment request has been received.</p>';">
    <input type="text" placeholder="Your name" required>
    <input type="email" placeholder="Your email" required>
    <input type="date" required>
    <select><option>Virtual appointment</option><option>In-store appointment</option></select>
    <button class="btn btn--dark">Request appointment</button>
  </form>
</div></div>


<div class="toast" id="toast"></div>

<script>
window.PRODUCT = <?= json_encode([
    'style'    => $product['style_no'],
    'title'    => $product['title'],
    'image'    => $product['images'][0]['thumb'],
    'stock'    => $product['stock'],
    'variants' => array_map(fn($v) => array_intersect_key($v, array_flip(['id','title','colour','karat','sku','grams','price','price_formatted','tint'])), $variants),
    'selected' => $sel['id'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/js/viewer360.js?v=2"></script>
<?php if (!empty($view360) && $view360['mode'] === 'model'): ?>
<script type="module" src="https://cdn.jsdelivr.net/npm/@google/model-viewer@3.5.0/dist/model-viewer.min.js"></script>
<?php endif; ?>
<script src="assets/js/product.js?v=4"></script>
</body>
</html>
