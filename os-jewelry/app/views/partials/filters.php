<?php
/**
 * Filter sidebar. Variables: $result (Catalog::search), $categoryLabel ('Category' | 'Collection' | null)
 * Every option carries data-facet / value; store.js keeps counts live from the API.
 */
$f = $result['facets'];
$groups = [
    'category'   => $categoryLabel,
    'shape'      => 'Stone Shape',
    'carat'      => 'Center Stone Size',
    'side'       => 'Side Stones',
    'setting'    => 'Setting Type',
    'type'       => 'Jewellery Type',
    'style_type' => 'Earring Back',
    'length'     => 'Length / Size',
];
// price slider in the visitor's currency (store.js converts back to EUR for the API)
$rate = Pricing::rate();
$pmin = (int)floor($result['price'][0] * $rate);
$pmax = (int)ceil($result['price'][1] * $rate);
$sym = Pricing::currencyInfo()['symbol'];
?>
<aside class="filters" id="filters" aria-label="Filters" data-filters>
  <div class="filters__head">
    <strong>Filter</strong>
    <button type="button" class="filters__close" data-filters-close aria-label="Close filters"><?= icon('close', 20) ?></button>
  </div>

  <div class="facet facet--search">
    <label class="facet__search"><?= icon('search', 16) ?>
      <input type="search" data-filter-q placeholder="Search name or style no." value="<?= e($result['filters']['q']) ?>" aria-label="Search in these products">
    </label>
  </div>

  <div class="facet facet--chips" data-active-chips hidden></div>

  <?php if (Pricing::display() !== 'hidden' && $pmax > $pmin): ?>
  <details class="facet" open>
    <summary>Price <span class="acc-ico"></span></summary>
    <div class="price-range" data-price-range data-min="<?= (int)$pmin ?>" data-max="<?= (int)$pmax ?>">
      <div class="price-range__inputs">
        <label><?= e($sym) ?> <input type="number" data-price-min min="<?= (int)$pmin ?>" max="<?= (int)$pmax ?>" value="<?= (int)$pmin ?>" aria-label="Minimum price"></label>
        <span>–</span>
        <label><?= e($sym) ?> <input type="number" data-price-max min="<?= (int)$pmin ?>" max="<?= (int)$pmax ?>" value="<?= (int)$pmax ?>" aria-label="Maximum price"></label>
      </div>
      <div class="price-range__slider">
        <div class="price-range__track"><span data-price-fill></span></div>
        <input type="range" data-price-slider="min" min="<?= (int)$pmin ?>" max="<?= (int)$pmax ?>" value="<?= (int)$pmin ?>" step="10" aria-label="Minimum price">
        <input type="range" data-price-slider="max" min="<?= (int)$pmin ?>" max="<?= (int)$pmax ?>" value="<?= (int)$pmax ?>" step="10" aria-label="Maximum price">
      </div>
    </div>
  </details>
  <?php endif; ?>

  <?php foreach ($groups as $name => $label):
      if ($name === 'shape'): /* metal colour – right after Category. Every piece is made in all three colours, so
                                  this does not hide products: it shows all photos in the chosen colour and pre-selects
                                  that colour on product pages and for the enquiry. */ ?>
  <details class="facet facet--color" data-color-group open>
    <summary>Color <span class="acc-ico"></span></summary>
    <ul class="facet__list">
      <?php foreach (['yellow' => 'Yellow Gold', 'white' => 'White Gold', 'rose' => 'Rose Gold'] as $val => $lab): ?>
        <li>
          <label class="check">
            <input type="checkbox" data-color value="<?= $val ?>">
            <span class="check__box"></span>
            <span class="sw sw--<?= ['yellow' => 'yg', 'white' => 'wg', 'rose' => 'rg'][$val] ?> sw--lg" aria-hidden="true"></span>
            <span class="check__label"><?= e($lab) ?></span>
            <span class="check__count">(<span data-result-count><?= (int)$result['total'] ?></span>)</span>
          </label>
        </li>
      <?php endforeach; ?>
    </ul>
  </details>
  <?php endif;
      if ($label === null || empty($f[$name]) || ($name !== 'category' && count($f[$name]) < 2 && empty($result['filters'][$name]))) continue;
      $i = 0; ?>
  <details class="facet" data-facet-group="<?= e($name) ?>"<?= in_array($name, ['category', 'shape', 'carat'], true) ? ' open' : '' ?>>
    <summary><?= e($label) ?> <span class="acc-ico"></span></summary>
    <ul class="facet__list<?= $name === 'shape' ? ' facet__list--shapes' : '' ?>">
      <?php foreach ($f[$name] as $value => $opt): $i++; $checked = in_array((string)$value, $result['filters'][$name], true); ?>
        <li<?= $i > 6 ? ' class="is-more" hidden' : '' ?>>
          <label class="check">
            <input type="checkbox" data-facet="<?= e($name) ?>" value="<?= e($value) ?>"<?= $checked ? ' checked' : '' ?>>
            <span class="check__box"></span>
            <?php if ($name === 'shape' && $value !== 'MIXED'): ?><span class="shape-ico"><?= icon('shape-' . strtolower((string)$value), 18) ?></span><?php endif; ?>
            <span class="check__label"><?= e($opt['label']) ?></span>
            <span class="check__count" data-count>(<?= (int)$opt['count'] ?>)</span>
          </label>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php if ($i > 6): ?><button type="button" class="facet__more" data-facet-more>Show <?= $i - 6 ?> more</button><?php endif; ?>
  </details>
  <?php endforeach; ?>

  <div class="filters__foot">
    <button type="button" class="btn btn--outline btn--sm" data-filters-clear>Clear all</button>
    <button type="button" class="btn btn--dark btn--sm filters__apply" data-filters-close>Show <span data-result-count><?= (int)$result['total'] ?></span> results</button>
  </div>
</aside>
