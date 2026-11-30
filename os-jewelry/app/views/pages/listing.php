<?php
/**
 * Product archive with live filter sidebar (all jewellery / category / sub-category).
 * Variables: $heading, $intro, $crumbs, $scope, $result, $categoryLabel, $tiles (sub-category chips)
 */
$totalLabel = fn($n) => 'There ' . ($n === 1 ? 'is 1 result' : "are $n results") . ' in total';
?>
<section class="page-head">
  <div class="container">
    <?= View::capture('partials/breadcrumbs', ['crumbs' => $crumbs]) ?>
    <h1><?= e($heading) ?></h1>
    <?php if (!empty($intro)): ?><p class="page-head__intro"><?= e($intro) ?></p><?php endif; ?>
  </div>
</section>

<?php if (!empty($tiles)): ?>
<section class="container sub-chips" aria-label="Collections">
  <?php foreach ($tiles as $t): ?>
    <a class="sub-chip" href="<?= e(url($t['url'])) ?>">
      <span class="sub-chip__img"><?php if ($t['image']): ?><img src="<?= e(url($t['image'])) ?>" alt="" loading="lazy" width="96" height="96"><?php endif; ?></span>
      <span class="sub-chip__name"><?= e($t['name']) ?></span>
    </a>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="container shop" data-shop data-scope='<?= e(json_encode($scope)) ?>' data-total="<?= (int)$result['total'] ?>">
  <?= View::capture('partials/filters', ['result' => $result, 'categoryLabel' => $categoryLabel]) ?>

  <div class="shop__main">
    <div class="toolbar">
      <button type="button" class="btn btn--outline btn--sm toolbar__filter" data-filters-open><?= icon('filter', 16) ?> Filter</button>
      <p class="toolbar__count" data-total-label><?= e($totalLabel((int)$result['total'])) ?></p>
      <div class="toolbar__cols" role="group" aria-label="Columns">
        <button type="button" data-cols="3" aria-label="3 columns"><?= icon('cols3', 18) ?></button>
        <button type="button" data-cols="4" aria-label="4 columns" class="is-active"><?= icon('cols4', 18) ?></button>
      </div>
      <label class="toolbar__sort">Sort by:
        <select data-sort>
          <?php foreach (Catalog::SORTS as $k => $label): ?>
            <option value="<?= e($k) ?>"<?= $result['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <div class="pgrid" data-grid data-cols="4" aria-live="polite">
      <?php foreach ($result['items'] as $c): ?><?= View::capture('partials/card', ['c' => $c]) ?><?php endforeach; ?>
    </div>
    <p class="shop__empty" data-empty<?= $result['total'] ? ' hidden' : '' ?>>No jewellery matches these filters. <button type="button" class="link-btn" data-filters-clear>Clear all filters</button></p>

    <div class="shop__more">
      <p class="shop__progress" data-progress>Showing <span data-shown><?= count($result['items']) ?></span> of <span data-result-count><?= (int)$result['total'] ?></span></p>
      <button type="button" class="btn btn--outline" data-load-more<?= $result['pages'] > 1 ? '' : ' hidden' ?>>Load more</button>
    </div>
  </div>
</section>
