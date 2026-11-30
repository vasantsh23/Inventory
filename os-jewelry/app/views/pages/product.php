<?php
/**
 * Product (design) page – same layout as the demo product page / evlovve.com, with "Add to enquiry"
 * instead of the cart. Variables: $page (ProductPage::load), $crumbs
 */
$d = $page['design'];
$s = $page['selected'];
$styles = $page['styles'];
$priceMode = Pricing::display();

// metals / karats this product is offered in (Admin → product → Options)
$offer = $page['offer'];
// default metal = the colour shown in the photos (so the first view is untinted), if it is offered
$tone = $s['images'][0]['tone'] ?? 'yellow';
$metal = ['yellow' => 'Yellow Gold', 'white' => 'White Gold', 'rose' => 'Rose Gold'][$tone] ?? 'Yellow Gold';
if (!in_array($metal, $offer['metals'], true)) {
    $metal = $offer['metals'][0];
}
$karat = in_array('18K', $offer['karats'], true) ? '18K' : $offer['karats'][0];
$variants = [];
foreach ($offer['metals'] as $m) {
    foreach ($offer['karats'] as $k) {
        $variants[] = ['id' => slugify("$m $k"), 'metal' => $m, 'karat' => $k, 'title' => "$m $k",
                       'swatch' => url('assets/color-variation/' . slugify("$m $k") . '.png')];
    }
}
$selId = slugify("$metal $karat");
$qSel = ProductPage::defaultQualityId($offer);
$qMap = array_column($offer["qualities"], null, "id");
$ct = fn($v) => ProductPage::ct($v);
$caratsFor = fn($x) => array_values(array_filter($styles, fn($st) => $st['xtype'] === $x));
$mainImg = $s['images'][0] ?? null;
$related = $page['related'];
?>
<div class="container breadcrumb">
  <div>
    <?php foreach ($crumbs as $i => [$label, $href]): ?>
      <?php if ($i): ?><span class="sep">•</span><?php endif; ?>
      <?php if ($href): ?><a href="<?= e(url($href)) ?>"><?= e($label) ?></a><?php else: ?><span class="current"><?= e($label) ?></span><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="breadcrumb__nav">
    <a href="<?= e(url($page['sub']['url'])) ?>" aria-label="Back to <?= e($page['sub']['name']) ?>"><?= icon('grid', 16) ?></a>
  </div>
</div>

<section class="container product product--live" id="product" data-metal="<?= e(ProductPage::METAL_SLUG[$metal]) ?>">
  <!-- Gallery -->
  <div class="gallery">
    <div class="gallery__thumbs" data-thumbs>
      <?php $i = 0; foreach ($s['images'] as $n => $im): ?>
        <button type="button" class="thumb<?= $i === 0 ? ' is-active' : '' ?>" data-index="<?= $i ?>" aria-label="Photo <?= $n + 1 ?>">
          <img src="<?= e($im['t']) ?>" alt="" width="52" height="52" data-tone="<?= e($im['tone']) ?>">
        </button>
        <?php if ($i === 0 && $page['view360']): $i++; ?>
          <button type="button" class="thumb thumb--360" data-index="<?= $i ?>" data-special aria-label="360° view"><span class="thumb360">360°</span></button>
        <?php endif; ?>
      <?php $i++; endforeach; ?>
      <?php if ($s['video']): ?>
        <button type="button" class="thumb thumb--video" data-index="<?= $i ?>" data-special aria-label="Video"><img src="<?= e($mainImg['t'] ?? '') ?>" alt=""><span class="thumb__play"><?= icon('play', 10) ?></span></button>
      <?php endif; ?>
    </div>
    <div class="gallery__main" data-slides>
      <?php $i = 0; foreach ($s['images'] as $n => $im): ?>
        <div class="slide<?= $i === 0 ? ' is-active' : '' ?>" data-index="<?= $i ?>">
          <img src="<?= e($im['l']) ?>" alt="<?= e($im['alt'] ?: $d['title'] . ' – photo ' . ($n + 1)) ?>" width="1000" height="1000" data-tone="<?= e($im['tone']) ?>" <?= $i ? 'loading="lazy" decoding="async"' : 'fetchpriority="high"' ?>>
        </div>
        <?php if ($i === 0 && $page['view360']): $i++; $v = $page['view360']; ?>
          <div class="slide slide--360" data-index="<?= $i ?>" data-special>
            <?php if ($v['mode'] === 'model'): ?>
              <model-viewer class="viewer3d" src="<?= e($v['src']) ?>" alt="<?= e($d['title']) ?> 3D model" camera-controls auto-rotate rotation-per-second="20deg" shadow-intensity="0.6" exposure="1.1" environment-image="neutral" touch-action="pan-y"></model-viewer>
              <span class="viewer360__hint">Drag to rotate</span>
            <?php else: ?>
              <div class="viewer360" data-viewer360='<?= e(json_encode($v['sets'], JSON_UNESCAPED_SLASHES)) ?>' tabindex="0" role="img" aria-label="360° view of <?= e($d['title']) ?>. Drag or use the arrow keys to rotate.">
                <canvas class="viewer360__canvas"></canvas>
                <div class="viewer360__loader"><span class="viewer360__pct">0%</span><span class="viewer360__bar"><i></i></span></div>
                <span class="viewer360__hint"><?= icon('chev-left', 14) ?> Drag to rotate <?= icon('chev-right', 14) ?></span>
                <button type="button" class="viewer360__play" aria-label="Pause rotation"></button>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      <?php $i++; endforeach; ?>
      <?php if ($s['video']): ?>
        <div class="slide slide--video" data-index="<?= $i ?>" data-special>
          <video src="<?= e($s['video']) ?>" controls playsinline preload="none" poster="<?= e($mainImg['l'] ?? '') ?>"></video>
        </div>
      <?php endif; ?>
      <button type="button" class="gallery__zoom" aria-label="Zoom" data-modal-open="zoom"><?= icon('expand', 18) ?></button>
    </div>
  </div>

  <!-- Info -->
  <div class="info">
    <div class="info__sticky">
      <h1 class="info__title"><?= e($d['title']) ?></h1>

      <div class="info__price">
        <?php if ($priceMode === 'hidden'): ?>
          <span class="price">Price on request</span>
        <?php else: ?>
          <span class="price" data-price><?= e(Pricing::money($s['prices'][$karat][$qSel])) ?></span>
        <?php endif; ?>
      </div>

      <fieldset class="variant">
        <legend class="variant__label">Color: <strong data-sel-variant><?= e("$metal $karat") ?></strong><span data-sel-grams> <?= number_format($s['grams'][$karat], 2) ?> Grams</span></legend>
        <div class="swatches">
          <?php foreach ($variants as $v): ?>
            <label class="swatch<?= $v['id'] === $selId ? ' is-active' : '' ?>" data-tooltip="<?= e($v['title']) ?>">
              <input type="radio" name="variant" value="<?= e($v['id']) ?>" data-metal="<?= e($v['metal']) ?>" data-karat="<?= e($v['karat']) ?>"<?= $v['id'] === $selId ? ' checked' : '' ?>>
              <img src="<?= e($v['swatch']) ?>" alt="<?= e($v['title']) ?>" width="34" height="34">
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <div class="diamond-weight" data-weights>
        Center Diamond Carats: <?= e($ct($s['carats'])) ?> ct<?php if ($s['total'] && $s['total'] != $s['carats']): ?><br>Total Carats: <?= e($ct($s['total'])) ?> ct<?php endif; ?>
      </div>

      <?php if (count($offer['qualities']) > 1): ?>
      <div class="more-options" data-quality-block>
        <div class="more-options__title">Diamond quality: <span class="more-options__value" data-quality-label><?= e($qMap[$qSel]['name'] ?? '') ?></span></div>
        <div class="more-options__list more-options__list--pills" role="radiogroup" aria-label="Diamond quality">
          <?php foreach ($offer['qualities'] as $q): ?>
            <button type="button" role="radio" class="more-option more-option--pill<?= $q['id'] === $qSel ? ' is-active' : '' ?>" data-quality="<?= (int)$q['id'] ?>" aria-checked="<?= $q['id'] === $qSel ? 'true' : 'false' ?>" title="<?= e(trim(($q['colour'] ? 'Colour ' . $q['colour'] : '') . ($q['clarity'] ? ' · clarity ' . $q['clarity'] : ''), ' ·')) ?>"><span class="more-option__label"><?= e($q['name']) ?></span></button>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($page['shapes']): $cur = array_values(array_filter($page['shapes'], fn($o) => $o['current']))[0] ?? null; ?>
      <div class="more-options shape-options">
        <div class="more-options__title">Shape: <span class="more-options__value"><?= e($cur['label'] ?? '') ?></span></div>
        <div class="more-options__list">
          <?php foreach ($page['shapes'] as $o): ?>
            <a href="<?= e(url($o['url'])) ?>" class="more-option shape-option<?= $o['current'] ? ' is-active' : '' ?>" title="<?= e($o['label']) ?>"<?= $o['current'] ? ' aria-current="page"' : '' ?>>
              <span class="more-option__img shape-option__icon"><?php if ($o['icon']): ?><?= icon($o['icon'], 30) ?><?php elseif ($o['thumb']): ?><img src="<?= e(url($o['thumb'])) ?>" alt=""><?php endif; ?></span>
              <span class="more-option__label"><?= e($o['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($page['sides']): $cur = array_values(array_filter($page['sides'], fn($o) => $o['current']))[0] ?? null; ?>
      <div class="more-options shape-options">
        <div class="more-options__title">Side Stones: <span class="more-options__value"><?= e($cur['label'] ?? '') ?></span></div>
        <div class="more-options__list">
          <?php foreach ($page['sides'] as $o): ?>
            <a href="<?= e(url($o['url'])) ?>" class="more-option shape-option<?= $o['current'] ? ' is-active' : '' ?>" title="<?= e($o['label']) ?>"<?= $o['current'] ? ' aria-current="page"' : '' ?>>
              <span class="more-option__img shape-option__icon"><?php if ($o['icon']): ?><?= icon($o['icon'], 30) ?><?php else: ?><span class="more-option__none">—</span><?php endif; ?></span>
              <span class="more-option__label"><?= e($o['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if (count($page['xtypes']) > 1): ?>
      <div class="more-options">
        <div class="more-options__title"><?= e($page['xname']) ?>: <span class="more-options__value" data-xtype-label><?= e($s['xlabel']) ?></span></div>
        <div class="more-options__list<?= $page['isLength'] ? ' more-options__list--pills' : '' ?>">
          <?php foreach ($page['xtypes'] as $x): $first = $caratsFor($x)[0]; ?>
            <a href="<?= e($first['url']) ?>" class="more-option<?= $page['isLength'] ? ' more-option--pill' : '' ?><?= $x === $s['xtype'] ? ' is-active' : '' ?>" data-xtype="<?= e($x) ?>">
              <?php if (!$page['isLength']): ?><span class="more-option__img"><?php if (!empty($page['xImages'][$x])): ?><img src="<?= e($page['xImages'][$x]) ?>" alt="" data-tone="<?= e($first['images'][0]['tone'] ?? 'white') ?>"><?php endif; ?></span><?php endif; ?>
              <span class="more-option__label"><?= e(title_case($x)) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php $caratOpts = $caratsFor($s['xtype']); if (count($caratOpts) > 1): ?>
      <div class="more-options" data-carat-block>
        <div class="more-options__title">Carat: <span class="more-options__value" data-carat-label><?= e($ct($s['carats'])) ?> ct</span></div>
        <div class="more-options__list more-options__list--pills" data-carat-list>
          <?php foreach ($caratOpts as $o): ?>
            <a href="<?= e($o['url']) ?>" class="more-option more-option--pill<?= $o['style'] === $s['style'] ? ' is-active' : '' ?>" data-style="<?= e($o['style']) ?>"><span class="more-option__label"><?= e($ct($o['carats'])) ?> ct</span></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php else: ?>
      <div class="more-options" data-carat-block hidden><div class="more-options__title">Carat: <span class="more-options__value" data-carat-label></span></div><div class="more-options__list more-options__list--pills" data-carat-list></div></div>
      <?php endif; ?>

      <div class="pill-select">
        <?= icon('pulse', 16) ?><span>SETTING: <span data-setting><?= e(strtoupper($s['setting'] ?: '—')) ?></span></span>
        <span class="pill-select__right">STYLE <span data-style-no><?= e($s['style']) ?></span></span>
      </div>

      <div class="info__links">
        <a href="#" data-modal-open="compare"><span class="ring-dot"></span>Compare colors</a>
        <a href="#" data-modal-open="ask"><?= icon('question', 17) ?>Ask a question</a>
        <a href="#" data-share><?= icon('share', 17) ?>Share</a>
      </div>

      <ul class="meta">
        <li><span>Available:</span> <?= e(ProductPage::karatLabel($offer['karats'])) ?> · <?= e(implode(', ', array_map(fn($m) => str_replace(' Gold', '', $m), $offer['metals']))) ?></li>
        <li><span>Style ID:</span> <span data-style-no><?= e($s['style']) ?></span></li>
        <li><span>Collection:</span> <a href="<?= e(url($page['sub']['url'])) ?>"><?= e($page['sub']['name']) ?></a></li>
        <li><span>Type:</span> <?= e($s['type'] ?: $page['top']['name']) ?></li>
        <li><span>SKU:</span> <span data-sku><?= e($s['style'] . '-' . strtoupper(substr(ProductPage::METAL_SLUG[$metal], 0, 1)) . 'G' . substr($karat, 0, 2)) ?></span></li>
      </ul>

      <div class="buy">
        <div class="qty-label">Quantity</div>
        <div class="buy__row">
          <div class="qty">
            <button type="button" data-qty="-1" aria-label="Decrease"><?= icon('minus', 16) ?></button>
            <input type="number" data-qty-input value="1" min="1" max="99" aria-label="Quantity">
            <button type="button" data-qty="1" aria-label="Increase"><?= icon('plus', 16) ?></button>
          </div>
          <button type="button" class="btn btn--dark" data-add-enquiry>Add to enquiry</button>
          <a class="btn-round" href="<?= e(url('enquiry')) ?>" aria-label="View enquiry list" title="View enquiry list"><?= icon('enquiry', 18) ?></a>
          <button type="button" class="btn-round" aria-label="Compare colors" data-modal-open="compare"><?= icon('compare', 18) ?></button>
        </div>
        <button type="button" class="btn btn--buy" data-enquire-now-style>Enquire now</button>
        <button type="button" class="btn btn--outline" data-modal-open="appointment"><?= icon('calendar', 16) ?> Book your appointment</button>
      </div>

      <div class="delivery">
        <div class="delivery__row"><?= icon('truck', 20) ?><span><strong><?= e(setting('delivery_text_1', '')) ?></strong></span></div>
        <div class="delivery__row"><?= icon('check', 20) ?><span><strong><?= e(setting('delivery_text_2', '')) ?></strong></span></div>
        <div class="delivery__row"><?= icon('box', 20) ?><span><?= e(setting('delivery_text_3', '')) ?></span></div>
      </div>

      <div class="accordion">
        <details open>
          <summary>Description <span class="acc-ico"></span></summary>
          <div class="accordion__body rte"><?= ProductPage::descriptionHtml($page) ?></div>
        </details>
        <details>
          <summary>Specifications <span class="acc-ico"></span></summary>
          <div class="accordion__body">
            <table class="specs" data-specs>
              <tr><th>Style number</th><td data-style-no><?= e($s['style']) ?></td></tr>
              <tr><th>Centre stone</th><td><?= e(title_case($d['stone'])) ?></td></tr>
              <?php if ($d['side_stone']): ?><tr><th>Side stones</th><td><?= e(title_case($d['side_stone'])) ?></td></tr><?php endif; ?>
              <tr><th>Setting</th><td data-setting-plain><?= e($s['setting'] ?: '—') ?></td></tr>
              <tr><th>Centre carat</th><td data-spec-carat><?= e($ct($s['carats'])) ?> ct</td></tr>
              <tr><th>Diamond quality</th><td data-quality-label><?= e($qMap[$qSel]['name'] ?? '') ?></td></tr>
              <tr><th>Total carat</th><td data-spec-total><?= $s['total'] ? e($ct($s['total'])) . ' ct' : '—' ?></td></tr>
              <?php if ($page['xtypes']): ?><tr><th><?= e($page['xname']) ?></th><td data-spec-xtype><?= e($s['xlabel']) ?></td></tr><?php endif; ?>
              <tr><th>Gold weight</th><td data-spec-grams>10K <?= number_format($s['grams']['10K'], 2) ?> g · 14K <?= number_format($s['grams']['14K'], 2) ?> g · 18K <?= number_format($s['grams']['18K'], 2) ?> g</td></tr>
            </table>
          </div>
        </details>
        <details>
          <summary>How enquiries work <span class="acc-ico"></span></summary>
          <div class="accordion__body"><p>Add this piece to your enquiry list in the metal and karat you like, then send the list from the enquiry page. We reply within one working day with availability, the final price and the delivery time – free and without obligation.</p></div>
        </details>
      </div>
    </div>
  </div>
</section>

<div class="marquee" aria-hidden="true">
  <div class="marquee__track">
    <?php for ($i = 0; $i < 6; $i++): ?>
      <span>Welcome to Orion Snow, fine diamond jewellery for every moment</span><span class="marquee__star">✦</span>
      <span>Yellow, white &amp; rose gold in 10K, 14K and 18K</span><span class="marquee__star">✦</span>
    <?php endfor; ?>
  </div>
</div>

<?php if ($related): ?>
<section class="container products-row">
  <div class="section-head">
    <h2>You May Also Like</h2>
    <p>More designs from <?= e($page['sub']['name']) ?> – tick the box to add them to your enquiry.</p>
  </div>
  <div class="pgrid pgrid--row">
    <?php foreach (array_slice($related, 0, 4) as $c): ?><?= View::capture('partials/card', ['c' => $c]) ?><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="container products-row" data-recent hidden>
  <div class="section-head">
    <h2>Recently Viewed</h2>
    <p>The pieces you looked at most recently.</p>
  </div>
  <div class="cards" data-recent-list></div>
</section>

<!-- sticky "Add to enquiry" bar -->
<div class="sticky-atc" data-sticky>
  <div class="container sticky-atc__inner">
    <?php if ($mainImg): ?><img src="<?= e($mainImg['t']) ?>" alt="" width="50" height="50" data-tone="<?= e($mainImg['tone']) ?>" data-sticky-img><?php endif; ?>
    <div class="sticky-atc__text">
      <span class="sticky-atc__style" data-style-no><?= e($s['style']) ?></span>
      <span class="sticky-atc__title"><?= e($d['title']) ?></span>
    </div>
    <?php if ($priceMode !== 'hidden'): ?><span class="sticky-atc__price" data-price><?= e(Pricing::money($s['prices'][$karat][$qSel])) ?></span><?php endif; ?>
    <select data-sticky-variant aria-label="Metal and karat">
      <?php foreach ($variants as $v): ?><option value="<?= e($v['id']) ?>"<?= $v['id'] === $selId ? ' selected' : '' ?>><?= e($v['title']) ?></option><?php endforeach; ?>
    </select>
    <button type="button" class="btn btn--dark btn--sm" data-add-enquiry>Add to enquiry</button>
  </div>
</div>

<!-- modals -->
<div class="modal" id="modal-zoom" role="dialog" aria-label="Zoomed photo"><div class="modal__box modal__box--zoom">
  <button type="button" class="modal__close" data-modal-close aria-label="Close"><?= icon('close', 22) ?></button>
  <img src="<?= e($mainImg['l'] ?? '') ?>" alt="<?= e($d['title']) ?>" loading="lazy" data-zoom-img data-tone="<?= e($mainImg['tone'] ?? 'white') ?>">
</div></div>

<div class="modal" id="modal-compare" role="dialog" aria-labelledby="compareTitle"><div class="modal__box">
  <button type="button" class="modal__close" data-modal-close aria-label="Close"><?= icon('close', 22) ?></button>
  <h3 id="compareTitle">Compare colors</h3>
  <p class="modal__sub">Style <span data-style-no><?= e($s['style']) ?></span> · <span data-compare-carat><?= e($ct($s['carats'])) ?></span> ct<?php if (count($offer['qualities']) > 1): ?> · <span data-quality-label><?= e($qMap[$qSel]['name'] ?? '') ?></span><?php endif; ?></p>
  <table class="compare">
    <thead><tr><th>Color</th><th>Gold weight</th><?php if ($priceMode !== 'hidden'): ?><th>Price</th><?php endif; ?></tr></thead>
    <tbody>
      <?php foreach ($variants as $v): ?>
        <tr data-variant-row="<?= e($v['id']) ?>"<?= $v['id'] === $selId ? ' class="is-current"' : '' ?>>
          <td><img src="<?= e($v['swatch']) ?>" alt=""><?= e($v['title']) ?></td>
          <td data-row-grams><?= number_format($s['grams'][$v['karat']], 2) ?> g</td>
          <?php if ($priceMode !== 'hidden'): ?><td><strong data-row-price><?= e(Pricing::money($s['prices'][$v['karat']][$qSel])) ?></strong></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div></div>

<?php foreach (['ask' => ['Ask a question', 'Send question', 'question'], 'appointment' => ['Book your appointment', 'Request appointment', 'appointment']] as $key => [$heading, $button, $type]): ?>
<div class="modal" id="modal-<?= $key ?>" role="dialog" aria-labelledby="<?= $key ?>Title"><div class="modal__box">
  <button type="button" class="modal__close" data-modal-close aria-label="Close"><?= icon('close', 22) ?></button>
  <h3 id="<?= $key ?>Title"><?= e($heading) ?></h3>
  <p class="modal__sub"><?= e($d['title']) ?> · style <span data-style-no><?= e($s['style']) ?></span></p>
  <form class="form" data-quick-form="<?= $type ?>" novalidate>
    <input type="text" name="name" placeholder="Your name *" required maxlength="100" autocomplete="name">
    <input type="email" name="email" placeholder="Your e-mail *" required maxlength="190" autocomplete="email">
    <input type="tel" name="phone" placeholder="Phone (optional)" maxlength="40" autocomplete="tel">
    <?php if ($type === 'appointment'): ?>
      <input type="date" name="preferred_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" aria-label="Preferred date" required>
      <select name="contact_method" aria-label="Appointment type"><option value="virtual">Virtual appointment</option><option value="in-store">In-store appointment</option></select>
      <textarea name="message" rows="3" maxlength="3000" placeholder="Anything we should prepare? (optional)"></textarea>
    <?php else: ?>
      <textarea name="message" rows="4" maxlength="3000" placeholder="Your question about this piece *" required></textarea>
    <?php endif; ?>
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <label class="consent"><input type="checkbox" name="consent" value="1" required> I agree that Orion Snow stores my details to answer this request.</label>
    <p class="form__error" data-form-error hidden></p>
    <button type="submit" class="btn btn--dark"><?= e($button) ?></button>
  </form>
</div></div>
<?php endforeach; ?>

<script nonce="<?= e(csp_nonce()) ?>">
window.PRODUCT = <?= json_encode([
    'designId' => (int)$d['id'],
    'title'    => $d['title'],
    'url'      => url($page['url']),
    'styles'   => $styles,
    'selected' => $s['style'],
    'initial'  => $s['style'],
    'variant'  => $selId,
    'variants' => $variants,
    'qualities'=> array_values(array_map(fn($q) => ['id' => $q['id'], 'name' => $q['name']], $offer['qualities'])),
    'quality'  => $qSel,
    'priceMode'=> $priceMode,
    'formToken'=> Spam::token('quick'),
    'from'     => $priceMode !== 'hidden' ? Pricing::money(ProductPage::lowest($styles)) : null,
    'recent'   => ['url' => url($page['url']), 'title' => $d['title'], 'img' => $s['images'][0]['m'] ?? null, 'style' => $s['style']],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
</script>
<?php if ($page['view360']): ?>
<script src="<?= e(asset('assets/js/viewer360.js')) ?>" defer></script>
<?php if ($page['view360']['mode'] === 'model'): ?><script type="module" src="https://cdn.jsdelivr.net/npm/@google/model-viewer@3.5.0/dist/model-viewer.min.js"></script><?php endif; ?>
<?php endif; ?>
<script src="<?= e(asset('assets/js/product-page.js')) ?>" defer></script>
