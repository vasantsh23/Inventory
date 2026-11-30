<?php
/** Product card. Variable: $c (from Catalog::card) */
$selected = EnquiryList::hasDesign((int)$c['id']);
$priceMode = Pricing::display();
$carat = $c['carat_min'] == $c['carat_max']
    ? rtrim(rtrim(number_format($c['carat_min'], 2), '0'), '.') . ' ct'
    : rtrim(rtrim(number_format($c['carat_min'], 2), '0'), '.') . ' – ' . rtrim(rtrim(number_format($c['carat_max'], 2), '0'), '.') . ' ct';
?>
<article class="pcard<?= $selected ? ' is-selected' : '' ?>" data-design="<?= (int)$c['id'] ?>">
  <a class="pcard__media" href="<?= e(url($c['url'])) ?>" tabindex="-1" aria-hidden="true">
    <?php if ($c['img1']): ?>
      <img class="pcard__img" src="<?= e(url($c['img1'])) ?>" alt="" data-tone="<?= e($c['tone1']) ?>" width="500" height="500" loading="lazy" decoding="async">
    <?php endif; ?>
    <?php if ($c['img2']): ?>
      <img class="pcard__img pcard__img--hover" src="<?= e(url($c['img2'])) ?>" alt="" data-tone="<?= e($c['tone2']) ?>" width="500" height="500" loading="lazy" decoding="async">
    <?php endif; ?>
    <span class="pcard__swatches" aria-hidden="true"><?php foreach ($c['metals'] ?? Pricing::METALS as $m): ?><i class="sw sw--<?= ['Yellow Gold' => 'yg', 'White Gold' => 'wg', 'Rose Gold' => 'rg'][$m] ?>"></i><?php endforeach; ?></span>
  </a>
  <div class="pcard__body">
    <span class="pcard__meta"><?= e($c['default_style']) ?> · <?= e($c['sub']) ?></span>
    <h3 class="pcard__title"><a href="<?= e(url($c['url'])) ?>"><?= e($c['title']) ?></a></h3>
    <span class="pcard__carat"><?= e($carat) ?> · <?= e(ProductPage::karatLabel($c['karats'] ?? Pricing::KARATS)) ?></span>
    <?php if ($priceMode !== 'hidden'): ?>
      <span class="pcard__price"><?= $priceMode === 'from' ? '<small>From</small> ' : '' ?><?= e(Pricing::money($c['price_min'])) ?></span>
    <?php else: ?>
      <span class="pcard__price pcard__price--request">Price on request</span>
    <?php endif; ?>
    <div class="pcard__actions">
      <label class="pcard__check">
        <input type="checkbox" data-enquiry-toggle value="<?= (int)$c['id'] ?>"<?= $selected ? ' checked' : '' ?>>
        <span>Select for enquiry</span>
      </label>
      <button type="button" class="btn btn--dark btn--sm pcard__enquire" data-enquire-now="<?= (int)$c['id'] ?>">Enquire</button>
    </div>
  </div>
</article>
