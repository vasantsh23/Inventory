<?php /** 404 page. Variables: $tree */ ?>
<section class="page-head">
  <div class="container">
    <h1>Page not found</h1>
    <p class="page-head__intro">The page you are looking for does not exist or has moved. Find your piece in one of our collections:</p>
  </div>
</section>
<section class="container" style="padding-bottom:70px">
  <div class="cat-grid">
    <?php foreach (array_slice($tree ?? [], 0, 6) as $t): ?>
      <a class="cat-tile" href="<?= e(url($t['url'])) ?>">
        <span class="cat-tile__img"><?php if ($t['image']): ?><img src="<?= e(url($t['image'])) ?>" alt="" loading="lazy" width="500" height="500"><?php endif; ?></span>
        <span class="cat-tile__body"><span class="cat-tile__name"><?= e($t['name']) ?></span><span class="cat-tile__meta"><?= (int)$t['designs'] ?> designs</span></span>
      </a>
    <?php endforeach; ?>
  </div>
  <p style="text-align:center;margin-top:34px"><a class="btn btn--dark" style="width:auto;padding:0 34px" href="<?= e(url('jewellery/all')) ?>">Browse all jewellery</a></p>
</section>
