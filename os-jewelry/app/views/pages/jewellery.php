<?php /** Jewellery main page: every category with its collections. Variables: $tree */ ?>
<section class="page-head">
  <div class="container">
    <?= View::capture('partials/breadcrumbs', ['crumbs' => [['Jewellery', null]]]) ?>
    <h1>Jewellery</h1>
    <p class="page-head__intro">Browse every Orion Snow collection – or <a href="<?= e(url('jewellery/all')) ?>">see all jewellery with filters</a>.</p>
  </div>
</section>

<div class="container">
  <?php foreach ($tree as $t): ?>
    <section class="cat-block" id="<?= e($t['slug']) ?>">
      <a class="cat-block__hero" href="<?= e(url($t['url'])) ?>">
        <?php if ($t['image']): ?><img src="<?= e(url($t['image_large'] ?? $t['image'])) ?>" alt="<?= e($t['name']) ?>" loading="lazy" width="1000" height="1000"><?php endif; ?>
      </a>
      <div class="cat-block__body">
        <div class="cat-block__head">
          <h2><a href="<?= e(url($t['url'])) ?>"><?= e($t['name']) ?></a></h2>
          <a class="cat-block__all" href="<?= e(url($t['url'])) ?>">View all <?= (int)$t['designs'] ?> designs <?= icon('arrow-right', 14) ?></a>
        </div>
        <?php if (!empty($t['description'])): ?><p class="cat-block__desc"><?= e($t['description']) ?></p><?php endif; ?>
        <div class="coll-grid coll-grid--compact">
          <?php foreach ($t['subs'] as $s): ?>
            <a class="coll-tile" href="<?= e(url($s['url'])) ?>">
              <span class="coll-tile__img"><?php if ($s['image']): ?><img src="<?= e(url($s['image'])) ?>" alt="" loading="lazy" width="500" height="500"><?php endif; ?></span>
              <span class="coll-tile__name"><?= e($s['name']) ?></span>
              <span class="coll-tile__meta"><?= (int)$s['designs'] ?> designs</span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endforeach; ?>
</div>
