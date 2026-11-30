<?php
/** Home page. Variables: $tree, $stats */
?>
<h1 class="sr-only"><?= e(setting('site_name', 'Orion Snow')) ?> – fine diamond jewellery</h1>

<!-- ============ TRUST BAR ============ -->
<section class="trust">
  <div class="container trust__inner">
    <div><?= icon('gem', 22) ?><span><strong><?= number_format($stats['styles']) ?>+ designs</strong>Across <?= (int)$stats['collections'] ?> collections</span></div>
    <div><?= icon('gold', 22) ?><span><strong>10K · 14K · 18K gold</strong>Yellow, white &amp; rose</span></div>
    <div><?= icon('enquiry', 22) ?><span><strong>Personal quotation</strong>Send one enquiry for all pieces</span></div>
    <div><?= icon('truck', 22) ?><span><strong>Insured delivery</strong>Made to order or from stock</span></div>
  </div>
</section>

<!-- ============ SHOP BY CATEGORY ============ -->
<section class="container home-section">
  <div class="section-head">
    <h2>Shop by Category</h2>
    <p>Six collections, hundreds of ways to wear diamonds.</p>
  </div>
  <div class="cat-grid">
    <?php foreach ($tree as $i => $t): ?>
      <a class="cat-tile" href="<?= e(url($t['url'])) ?>">
        <span class="cat-tile__img"><?php if ($t['image']): ?><img src="<?= e(url($t['image'])) ?>"<?= $t['image_large'] ? ' srcset="' . e(url($t['image'])) . ' 500w, ' . e(url($t['image_large'])) . ' 1000w" sizes="(max-width: 760px) 50vw, 33vw"' : '' ?> alt="<?= e($t['name']) ?>" width="500" height="500"<?= $i < 3 ? ($i === 0 ? ' fetchpriority="high"' : '') : ' loading="lazy"' ?> decoding="async"><?php endif; ?></span>
        <span class="cat-tile__body">
          <span class="cat-tile__name"><?= e($t['name']) ?></span>
          <span class="cat-tile__meta"><?= (int)$t['designs'] ?> designs · <?= count($t['subs']) ?> collections</span>
          <span class="cat-tile__cta">Shop now <?= icon('arrow-right', 14) ?></span>
        </span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ COLLECTIONS (tabs per category) ============ -->
<section class="home-section home-section--soft">
  <div class="container">
    <div class="section-head">
      <h2>Explore Our Collections</h2>
      <p>From classic solitaires to tennis necklaces – every collection in one place.</p>
    </div>
    <div class="tabs" role="tablist" data-tabs>
      <?php foreach ($tree as $i => $t): ?>
        <button type="button" role="tab" id="tab-<?= e($t['slug']) ?>" aria-controls="panel-<?= e($t['slug']) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? ' class="is-active"' : '' ?>><?= e($t['name']) ?></button>
      <?php endforeach; ?>
    </div>
    <?php foreach ($tree as $i => $t): ?>
      <div class="coll-grid" role="tabpanel" id="panel-<?= e($t['slug']) ?>" aria-labelledby="tab-<?= e($t['slug']) ?>"<?= $i ? ' hidden' : '' ?>>
        <?php foreach ($t['subs'] as $s): ?>
          <a class="coll-tile" href="<?= e(url($s['url'])) ?>">
            <span class="coll-tile__img"><?php if ($s['image']): ?><img src="<?= e(url($s['image'])) ?>" alt="" loading="lazy" width="500" height="500"><?php endif; ?></span>
            <span class="coll-tile__name"><?= e($s['name']) ?></span>
            <span class="coll-tile__meta"><?= (int)$s['designs'] ?> designs</span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
