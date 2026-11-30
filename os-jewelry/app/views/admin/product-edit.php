<?php
/**
 * Shopify / WooCommerce-style product editor.
 * Variables: $d (product), $variants, $errors, $isNew, $stats, $path, $tree, $lists
 * All product inputs belong to the form "pf" (form attribute), so the media card can use its own forms in between.
 */
$F = ' form="pf"';
$v = fn($k) => e((string)($d[$k] ?? ''));
$action = $isNew ? url('admin/products/new') : url('admin/products/' . $d['id']);
$optName = $d['x_type_name'] !== '' ? $d['x_type_name'] : 'Style type / length';
$metalSw = ['Yellow Gold' => 'yellow-gold-18k', 'White Gold' => 'white-gold-18k', 'Rose Gold' => 'rose-gold-18k'];
$datalist = function (string $id, array $options): string {
    $h = '<datalist id="' . $id . '">';
    foreach ($options as $o) {
        $h .= '<option value="' . e($o) . '">';
    }
    return $h . '</datalist>';
};
// price range over offered karats (manual prices included)
$prices = [];
$manual = 0;
foreach ($variants as $vr) {
    if ($vr['remove'] || $vr['carats'] === '') {
        continue;
    }
    $row = $vr + ['carats' => (float)$vr['carats']];
    foreach (['10', '14', '18'] as $n) {
        $row['mp' . $n] = $vr['mp' . $n] === '' ? null : (float)$vr['mp' . $n];
        $row['price' . $n] = $vr['price' . $n] === '' ? null : (float)$vr['price' . $n];
        $manual += $vr['price' . $n] !== '' ? 1 : 0;
    }
    $prices = array_merge($prices, array_values(Pricing::forProduct($row, $d['karats'])));
}
$siteName = setting('site_name', 'Orion Snow');
$return = $isNew ? '' : 'admin/products/' . $d['id'];
$varCount = count(array_filter($variants, fn($x) => !$x['remove']));
?>
<form id="pf" method="post" action="<?= e($action) ?>" data-product-form><?= Admin::field() ?></form>

<div class="pe-savebar" data-savebar hidden>
  <span><?= icon('edit', 15) ?> Unsaved changes</span>
  <div>
    <button type="button" class="adm-btn adm-btn--sm adm-btn--ghost pe-savebar__discard" data-discard>Discard</button>
    <button type="submit" class="adm-btn adm-btn--sm adm-btn--primary"<?= $F ?>>Save</button>
  </div>
</div>

<?php if ($errors): ?>
  <div class="adm-errors" role="alert"><b>Please fix <?= count($errors) === 1 ? 'this' : 'these ' . count($errors) . ' things' ?> before saving:</b><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="pe">
  <div class="pe__main">

    <!-- ============ TITLE & DESCRIPTION ============ -->
    <section class="adm-card">
      <div class="adm-card__body adm-form">
        <label class="adm-field"><span>Title</span><input type="text" name="title" value="<?= $v('title') ?>" required maxlength="200" placeholder="e.g. Emerald Cut Prong Set Diamond Stud Earrings" data-seo-src="title"<?= $F ?>></label>
        <div class="adm-field">
          <span>Description</span>
          <div class="rte-box" data-rte>
            <div class="rte-bar" role="toolbar" aria-label="Formatting">
              <button type="button" data-cmd="bold" title="Bold (Ctrl+B)" aria-label="Bold"><b>B</b></button>
              <button type="button" data-cmd="italic" title="Italic (Ctrl+I)" aria-label="Italic"><i>I</i></button>
              <button type="button" data-cmd="underline" title="Underline" aria-label="Underline"><u>U</u></button>
              <span class="rte-sep"></span>
              <button type="button" data-cmd="formatBlock" data-arg="h3" title="Heading" aria-label="Heading">H</button>
              <button type="button" data-cmd="formatBlock" data-arg="p" title="Paragraph" aria-label="Paragraph">¶</button>
              <button type="button" data-cmd="insertUnorderedList" title="Bullet list" aria-label="Bullet list">• List</button>
              <button type="button" data-cmd="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>
              <span class="rte-sep"></span>
              <button type="button" data-cmd="createLink" title="Link" aria-label="Insert link">Link</button>
              <button type="button" data-cmd="unlink" title="Remove link" aria-label="Remove link">Unlink</button>
              <button type="button" data-cmd="removeFormat" title="Clear formatting" aria-label="Clear formatting">Clear</button>
              <button type="button" class="rte-html" data-rte-html title="Edit HTML" aria-pressed="false">&lt;/&gt;</button>
            </div>
            <div class="rte-area" contenteditable="true" data-rte-area data-placeholder="Leave empty to use the automatic description (built from stone, setting, carats and metals)."><?= Html::clean($d['description'] ?? '') ?></div>
            <textarea name="description" class="rte-source" data-rte-source hidden<?= $F ?>><?= e(Html::clean($d['description'] ?? '')) ?></textarea>
          </div>
          <small>Shown on the product page under "Description". Bold, italic, headings, lists and links are kept; other formatting is removed.</small>
        </div>
      </div>
    </section>

    <!-- ============ MEDIA ============ -->
    <section class="adm-card" id="media">
      <div class="adm-card__head">
        <h2>Media</h2>
        <?php if (!$isNew && $variants): ?>
          <label class="pe-varpick">Images of
            <select data-media-switch aria-label="Variant">
              <?php foreach ($variants as $vr): if (strpos($vr['id'], 'new_') === 0) continue; ?>
                <option value="<?= e($vr['id']) ?>"><?= e($vr['style_no']) ?> · <?= e(ProductPage::ct((float)$vr['carats'])) ?> ct<?= $vr['x_type'] !== '' ? ' · ' . e(title_case($vr['x_type'])) : '' ?> (<?= count($vr['images']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
      </div>
      <div class="adm-card__body">
        <?php if ($isNew): ?>
          <p class="pe-empty"><?= icon('image', 22) ?> Save the product first, then add images to each variant here.</p>
        <?php else: foreach ($variants as $vi => $vr): if (strpos($vr['id'], 'new_') === 0) continue; $ret = $return . '?variant=' . $vr['id'] . '#media'; ?>
          <div class="pe-media" data-media-panel="<?= e($vr['id']) ?>"<?= $vi ? ' hidden' : '' ?>>
            <?php if ($vr['images']): ?>
              <div class="adm-images">
                <?php foreach ($vr['images'] as $i => $im): ?>
                  <div class="adm-image<?= $i === 0 ? ' adm-image--main' : '' ?>">
                    <a href="<?= e(url($im['path_large'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url($im['path_medium'])) ?>" alt="Image <?= $i + 1 ?> of <?= e($vr['style_no']) ?>" loading="lazy" width="500" height="500"></a>
                    <div class="adm-image__bar">
                      <span class="adm-image__pos"><?= $i === 0 ? '<b>Main</b>' : '#' . ($i + 1) ?></span>
                      <form method="post" action="<?= e(url('admin/styles/' . $vr['id'] . '/images/' . $im['id'])) ?>">
                        <?= Admin::field() ?><input type="hidden" name="return" value="<?= e($ret) ?>">
                        <?php if ($i > 0): ?>
                          <button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="main" title="Make main image" aria-label="Make main image"><?= icon('star', 13) ?></button>
                          <button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="up" title="Move left" aria-label="Move left"><?= icon('chev-left', 13) ?></button>
                        <?php endif; ?>
                        <?php if ($i < count($vr['images']) - 1): ?><button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="down" title="Move right" aria-label="Move right"><?= icon('chev-right', 13) ?></button><?php endif; ?>
                        <button class="adm-btn adm-btn--sm adm-btn--icon adm-btn--danger" name="action" value="remove" title="Remove" aria-label="Remove image" data-confirm="Remove this image from <?= e($vr['style_no']) ?>?"><?= icon('trash', 13) ?></button>
                      </form>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="pe-empty pe-empty--warn"><?= icon('image', 20) ?> <?= e($vr['style_no']) ?> has no images yet.</p>
            <?php endif; ?>
            <div class="pe-media__tools">
              <form method="post" action="<?= e(url('admin/styles/' . $vr['id'] . '/images')) ?>" enctype="multipart/form-data" class="pe-media__upload">
                <?= Admin::field() ?><input type="hidden" name="return" value="<?= e($ret) ?>">
                <div class="adm-drop" data-drop data-drop-auto>
                  <?= icon('upload', 20) ?>
                  <span>Drop images for <b><?= e($vr['style_no']) ?></b> here or <label class="pe-link"><input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple hidden>choose files</label></span>
                  <small>PNG, JPG or WebP · max. 20 MB · converted to WebP automatically</small>
                </div>
              </form>
              <div class="pe-media__btns">
                <button type="button" class="adm-btn adm-btn--sm" data-media-picker data-multiple
                        data-action="<?= e(url('admin/styles/' . $vr['id'] . '/images/attach')) ?>" data-return="<?= e($ret) ?>"
                        data-title="Add images to <?= e($vr['style_no']) ?>"><?= icon('image', 14) ?> Choose from library</button>
                <?php if ($vr['images'] && $varCount > 1): ?>
                  <form method="post" action="<?= e(url('admin/styles/' . $vr['id'] . '/images/copy')) ?>" data-confirm="Replace the images of all other variants of this product with these <?= count($vr['images']) ?> image(s)?">
                    <?= Admin::field() ?><input type="hidden" name="return" value="<?= e($ret) ?>">
                    <button type="submit" class="adm-btn adm-btn--sm"><?= icon('image', 14) ?> Use these images for all variants</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </section>

    <!-- ============ VARIANTS ============ -->
    <section class="adm-card" id="variants">
      <div class="adm-card__head">
        <h2>Variants <span class="muted" style="font-weight:400" data-variant-count>(<?= $varCount ?>)</span></h2>
        <div style="display:flex;gap:8px"><button type="button" class="adm-btn adm-btn--sm" data-toggle-prices aria-pressed="<?= $manual ? 'true' : 'false' ?>">€ Edit prices</button>
        <button type="button" class="adm-btn adm-btn--sm" data-add-variant><?= icon('plus', 14) ?> Add variant</button></div>
      </div>
      <div class="adm-card__body pe-variants-intro">
        <p class="muted" style="margin:0">Each variant is one style number. Customers choose <b>Carat</b><?= ' and <b data-optname-label>' . e($optName) . '</b>' ?> on the product page, plus the <b>metal</b> and <b>karat</b> you offer under <i>Options</i>. Prices come from the formula; type a price to set it manually (EUR incl. VAT).</p>
      </div>
      <div class="adm-table-wrap">
        <table class="adm-table pe-vt<?= $manual ? ' show-prices' : '' ?>" data-variant-table>
          <thead>
            <tr>
              <th></th><th>Style no.</th><th>Carat</th><th>Total ct</th><th data-optname-head><?= e($optName) ?></th>
              <th class="num" colspan="3">Gold weight (g)<br><small>10K · 14K · 18K</small></th>
              <th class="num pe-psum">Price</th><th class="num pe-pin" colspan="3">Manual price (€)<br><small>10K · 14K · 18K · empty = formula</small></th>
              <th>Visible</th><th></th>
            </tr>
          </thead>
          <tbody data-variant-rows>
            <?php foreach ($variants as $vr):
                $key = e($vr['id']);
                $isNewRow = strpos($vr['id'], 'new_') === 0;
                $formula = (!$isNewRow || $vr['carats'] !== '') ? Pricing::formulaFor(['carats' => (float)$vr['carats'], 'total_carat' => $vr['total_carat'], 'mp10' => $vr['mp10'] === '' ? null : (float)$vr['mp10'], 'mp14' => $vr['mp14'] === '' ? null : (float)$vr['mp14'], 'mp18' => $vr['mp18'] === '' ? null : (float)$vr['mp18']]) : [];
                $num = fn($f, $w = 'w-s') => '<input class="' . $w . '" type="text" inputmode="decimal" name="variants[' . $key . '][' . $f . ']" value="' . e($vr[$f]) . '"' . $F . '>';
            ?>
              <tr class="pe-vrow<?= $vr['remove'] ? ' is-removed' : '' ?><?= !$vr['is_visible'] ? ' is-off' : '' ?>" data-variant-row>
                <td><?php if ($vr['thumb']): ?><img class="adm-thumb" src="<?= e(url($vr['thumb'])) ?>" alt="" width="44" height="44" loading="lazy"><?php else: ?><span class="adm-thumb" title="No image"></span><?php endif; ?></td>
                <td><input class="w-m mono" type="text" name="variants[<?= $key ?>][style_no]" value="<?= e($vr['style_no']) ?>" placeholder="CE12345" maxlength="40" style="text-transform:uppercase" aria-label="Style number"<?= $F ?>></td>
                <td><?= $num('carats') ?></td>
                <td><?= $num('total_carat') ?></td>
                <td><input class="w-m" type="text" name="variants[<?= $key ?>][x_type]" value="<?= e($vr['x_type']) ?>" list="dl-x_type" placeholder="—" aria-label="<?= e($optName) ?>"<?= $F ?>></td>
                <?php foreach (['10', '14', '18'] as $n): ?><td class="num"><?= str_replace('class="w-s"', 'class="w-s' . (in_array($n . 'K', $d['karats'], true) ? '' : ' is-dim') . '" aria-label="' . $n . 'K gold weight"', $num('mp' . $n)) ?></td><?php endforeach; ?>
                <td class="num pe-psum nowrap"><?php $rp = (!$isNewRow || $vr['carats'] !== '') ? Pricing::forProduct(['carats' => (float)$vr['carats'], 'total_carat' => $vr['total_carat']] + array_map(fn($x) => $x === '' ? null : (float)$x, array_intersect_key($vr, array_flip(['mp10', 'mp14', 'mp18', 'price10', 'price14', 'price18']))), $d['karats']) : []; echo $rp ? e(Pricing::money(min($rp), 'EUR')) . (max($rp) > min($rp) ? '<br><small class="muted">to ' . e(Pricing::money(max($rp), 'EUR')) . '</small>' : '') : '<span class="muted">—</span>'; ?></td>
                <?php foreach (['10', '14', '18'] as $n): ?><td class="num pe-pin"><input class="w-p<?= in_array($n . 'K', $d['karats'], true) ? '' : ' is-dim' ?>" type="text" inputmode="decimal" name="variants[<?= $key ?>][price<?= $n ?>]" value="<?= e($vr['price' . $n]) ?>" placeholder="<?= isset($formula[$n . 'K']) ? e(number_format($formula[$n . 'K'], 2, '.', '')) : 'auto' ?>" title="Empty = formula<?= isset($formula[$n . 'K']) ? ' (' . e(Pricing::money($formula[$n . 'K'], 'EUR')) . ')' : '' ?>" aria-label="<?= $n ?>K price"<?= $F ?>></td><?php endforeach; ?>
                <td><label class="pe-switch"><input type="checkbox" name="variants[<?= $key ?>][is_visible]" value="1"<?= $vr['is_visible'] ? ' checked' : '' ?> aria-label="Visible"<?= $F ?>><span></span></label></td>
                <td class="adm-col-actions">
                  <?php if (!$isNewRow): ?><a class="adm-btn adm-btn--sm adm-btn--icon" href="<?= e(url('admin/styles/' . $vr['id'])) ?>" title="More details (video, images, title override)" aria-label="More details for <?= e($vr['style_no']) ?>"><?= icon('edit', 13) ?></a><?php endif; ?>
                  <label class="pe-remove" title="Remove variant"><input type="checkbox" name="variants[<?= $key ?>][remove]" value="1"<?= $vr['remove'] ? ' checked' : '' ?> data-remove-toggle aria-label="Remove <?= e($vr['style_no']) ?>"<?= $F ?>><?= icon('trash', 13) ?></label>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <template data-variant-template>
        <tr class="pe-vrow is-new" data-variant-row>
          <td><span class="adm-thumb" title="Images can be added after saving"></span></td>
          <td><input class="w-m mono" type="text" name="variants[__KEY__][style_no]" placeholder="CE12345" maxlength="40" style="text-transform:uppercase" aria-label="Style number"<?= $F ?>></td>
          <td><input class="w-s" type="text" inputmode="decimal" name="variants[__KEY__][carats]" aria-label="Carat"<?= $F ?>></td>
          <td><input class="w-s" type="text" inputmode="decimal" name="variants[__KEY__][total_carat]" aria-label="Total carat"<?= $F ?>></td>
          <td><input class="w-m" type="text" name="variants[__KEY__][x_type]" list="dl-x_type" placeholder="—" aria-label="Option value"<?= $F ?>></td>
          <?php foreach (['10', '14', '18'] as $n): ?><td class="num"><input class="w-s" type="text" inputmode="decimal" name="variants[__KEY__][mp<?= $n ?>]" aria-label="<?= $n ?>K gold weight"<?= $F ?>></td><?php endforeach; ?>
          <td class="num pe-psum muted">after saving</td>
          <?php foreach (['10', '14', '18'] as $n): ?><td class="num pe-pin"><input class="w-p" type="text" inputmode="decimal" name="variants[__KEY__][price<?= $n ?>]" placeholder="auto" aria-label="<?= $n ?>K price"<?= $F ?>></td><?php endforeach; ?>
          <td><label class="pe-switch"><input type="checkbox" name="variants[__KEY__][is_visible]" value="1" checked aria-label="Visible"<?= $F ?>><span></span></label></td>
          <td class="adm-col-actions"><button type="button" class="adm-btn adm-btn--sm adm-btn--icon adm-btn--danger" data-drop-row aria-label="Remove this new variant"><?= icon('close', 13) ?></button></td>
        </tr>
      </template>
      <?= $datalist('dl-x_type', $lists['x_type']) ?>
      <div class="adm-card__foot" style="justify-content:space-between">
        <span class="muted">Tip: copy a row's gold weights by tabbing through · rows marked for removal go to the Trash when you save.</span>
        <button type="button" class="adm-btn adm-btn--sm" data-add-variant><?= icon('plus', 14) ?> Add variant</button>
      </div>
    </section>

    <!-- ============ SEO ============ -->
    <section class="adm-card">
      <div class="adm-card__head"><h2>Search engine listing</h2></div>
      <div class="adm-card__body adm-form">
        <div class="pe-serp" data-serp>
          <span class="pe-serp__site"><?= e($siteName) ?> <small><?= e(rtrim(absolute_url(), '/')) ?> › jewellery › …</small></span>
          <span class="pe-serp__title" data-serp-title><?= e(($d['seo_title'] ?: $d['title'] ?: 'Product title') . ' | ' . $siteName) ?></span>
          <span class="pe-serp__desc" data-serp-desc><?= e($d['seo_description'] ?: 'Automatic: title, carat, metals and the "from" price.') ?></span>
        </div>
        <label class="adm-field"><span>Page title <small class="pe-count" data-count-for="seo_title"></small></span><input type="text" name="seo_title" value="<?= $v('seo_title') ?>" maxlength="200" placeholder="<?= $v('title') ?: 'Same as the product title' ?>" data-seo-src="seo_title" data-count="60"<?= $F ?>></label>
        <label class="adm-field"><span>Meta description <small class="pe-count" data-count-for="seo_description"></small></span><textarea name="seo_description" rows="3" maxlength="320" placeholder="Automatic" data-seo-src="seo_description" data-count="160"<?= $F ?>><?= $v('seo_description') ?></textarea></label>
        <label class="adm-field"><span>URL handle</span>
          <span class="pe-prefix"><span>/jewellery/…/</span><input type="text" name="slug" value="<?= $v('slug') ?>" maxlength="200" pattern="[a-z0-9\-]*" placeholder="created from the title"<?= $F ?>></span>
          <small>Changing it keeps the old address working (301 redirect).</small>
        </label>
      </div>
    </section>
  </div>

  <!-- ============ SIDEBAR ============ -->
  <aside class="pe__side">
    <section class="adm-card">
      <div class="adm-card__head"><h2>Status</h2></div>
      <div class="adm-card__body adm-form">
        <select class="adm-input" name="status" aria-label="Status"<?= $F ?>>
          <option value="active"<?= $d['is_visible'] ? ' selected' : '' ?>>Active – shown on the website</option>
          <option value="hidden"<?= !$d['is_visible'] ? ' selected' : '' ?>>Hidden – not shown</option>
        </select>
        <label class="adm-check"><input type="checkbox" name="is_featured" value="1"<?= $d['is_featured'] ? ' checked' : '' ?><?= $F ?>> <?= icon('star', 14) ?> Featured</label>
        <label class="adm-field"><span>Sort order</span><input type="number" name="sort_order" value="<?= (int)$d['sort_order'] ?>"<?= $F ?>><small>Lower = earlier when sorted by "Featured".</small></label>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Product organisation</h2></div>
      <div class="adm-card__body adm-form">
        <label class="adm-field"><span>Collection</span>
          <select name="category_id" required<?= $F ?>>
            <option value="">Choose…</option>
            <?php foreach ($tree as $t): ?><optgroup label="<?= e($t['name']) ?>"><?php foreach ($t['subs'] as $s): ?><option value="<?= $s['id'] ?>"<?= (int)$d['category_id'] === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
          </select>
        </label>
        <label class="adm-field"><span>Jewellery type</span><input type="text" name="jewellery_type" value="<?= $v('jewellery_type') ?>" list="dl-type" placeholder="RING, STUD, PENDANT…"<?= $F ?>></label>
        <label class="adm-field"><span>Setting</span><input type="text" name="setting" value="<?= $v('setting') ?>" list="dl-setting" placeholder="PRONG, BEZEL, HALO…"<?= $F ?>></label>
        <div class="adm-form-grid">
          <label class="adm-field"><span>Centre stone</span><input type="text" name="stone" value="<?= $v('stone') ?>" list="dl-stone" required<?= $F ?>></label>
          <label class="adm-field"><span>Side stones</span><input type="text" name="side_stone" value="<?= $v('side_stone') ?>" list="dl-stone" placeholder="None"<?= $F ?>></label>
        </div>
        <label class="adm-field"><span>Product group</span><input class="mono" type="text" name="product_group" value="<?= $v('product_group') ?>" list="dl-group" placeholder="created from the title"<?= $F ?>><small>Products with the same group are linked on the product page (Shape / Side Stones selectors).</small></label>
        <?= $datalist('dl-type', $lists['jewellery_type']) . $datalist('dl-setting', $lists['setting']) . $datalist('dl-stone', $lists['stone']) . $datalist('dl-group', $lists['product_group']) ?>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Options</h2></div>
      <div class="adm-card__body adm-form">
        <div class="adm-field"><span>Metal colours offered</span>
          <div class="pe-chips">
            <?php foreach (Pricing::METALS as $m): ?>
              <label class="pe-chip"><input type="checkbox" name="metals[]" value="<?= e($m) ?>"<?= in_array($m, $d['metals'], true) ? ' checked' : '' ?><?= $F ?>><img src="<?= e(url('assets/color-variation/' . $metalSw[$m] . '.png')) ?>" alt="" width="18" height="18"> <?= e(str_replace(' Gold', '', $m)) ?></label>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="adm-field"><span>Karats offered</span>
          <div class="pe-chips">
            <?php foreach (array_reverse(Pricing::KARATS) as $k): ?>
              <label class="pe-chip"><input type="checkbox" name="karats[]" value="<?= $k ?>"<?= in_array($k, $d['karats'], true) ? ' checked' : '' ?> data-karat-toggle<?= $F ?>> <?= $k ?></label>
            <?php endforeach; ?>
          </div>
          <small>Customers only see these swatches; prices and "From" use only the karats offered.</small>
        </div>
        <div class="adm-field"><span>Diamond qualities offered</span>
          <div class="pe-chips">
            <?php foreach (Pricing::qualities() as $q): ?>
              <label class="pe-chip"><input type="checkbox" name="qualities[]" value="<?= (int)$q['id'] ?>"<?= in_array($q['id'], $d['qualities'], true) ? ' checked' : '' ?><?= $F ?>> <?= e($q['name']) ?><?= $q['is_default'] ? ' <small class="muted">default</small>' : '' ?></label>
            <?php endforeach; ?>
          </div>
          <small>The customer picks one on the product page; the price follows its rate per carat. Rates: <a href="<?= e(url('admin/pricing#qualities')) ?>">Pricing</a>.</small>
        </div>
        <label class="adm-field"><span>Name of the second option</span><input type="text" name="x_type_name" value="<?= $v('x_type_name') ?>" list="dl-optname" placeholder="Style Type" data-optname<?= $F ?>><small>Shown above the choice on the product page, e.g. "Earring Back" or "Length".</small></label>
        <?= $datalist('dl-optname', $lists['x_type_name']) ?>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Pricing</h2></div>
      <div class="adm-card__body">
        <?php if ($prices): ?>
          <p class="pe-price"><?= e(Pricing::money(min($prices), 'EUR')) ?><?= max($prices) > min($prices) ? ' – ' . e(Pricing::money(max($prices), 'EUR')) : '' ?></p>
          <p class="muted" style="margin:4px 0 0"><?= $manual ? $manual . ' manual price(s), the rest from the formula.' : 'All prices from the formula.' ?> <a href="<?= e(url('admin/settings')) ?>">Formula settings</a></p>
        <?php else: ?>
          <p class="muted" style="margin:0">Prices appear after you enter carats and gold weights.</p>
        <?php endif; ?>
      </div>
    </section>

    <?php if (!$isNew): ?>
    <section class="adm-card">
      <div class="adm-card__head"><h2>Insights</h2></div>
      <div class="adm-card__body">
        <dl class="adm-dl pe-dl">
          <dt>Enquiries</dt><dd><?= (int)($stats['enquiries'] ?? 0) ?></dd>
          <dt>Pieces asked</dt><dd><?= (int)($stats['pieces'] ?? 0) ?></dd>
          <dt>Last enquiry</dt><dd><?= !empty($stats['last']) ? e(date('d/m/Y', strtotime($stats['last']))) : '—' ?></dd>
        </dl>
        <?php if (!empty($stats['enquiries'])): ?><p style="margin:10px 0 0"><a href="<?= e(url('admin/enquiries?q=' . urlencode($variants[0]['style_no'] ?? ''))) ?>">Show enquiries</a></p><?php endif; ?>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>On the website</h2></div>
      <div class="adm-card__body">
        <?php if ($path): ?><p style="margin:0 0 8px;word-break:break-all"><a href="<?= e(url($path)) ?>" target="_blank" rel="noopener" class="mono"><?= e('/' . $path) ?></a></p><?php endif; ?>
        <p class="muted" style="margin:0">Last change: <?= !empty($d['updated_at']) ? e(date('d/m/Y H:i', strtotime($d['updated_at']))) : '—' ?></p>
      </div>
      <div class="adm-card__foot" style="justify-content:flex-start">
        <form method="post" action="<?= e(url('admin/products/' . $d['id'] . '/delete')) ?>" data-confirm="Move this product and all its variants to the trash?"><?= Admin::field() ?><button type="submit" class="adm-btn adm-btn--sm adm-btn--danger"><?= icon('trash', 13) ?> Move product to trash</button></form>
      </div>
    </section>
    <?php endif; ?>
  </aside>
</div>

<div class="pe-bottom">
  <a class="adm-btn" href="<?= e(url('admin/products')) ?>">Cancel</a>
  <button type="submit" class="adm-btn adm-btn--primary"<?= $F ?>><?= $isNew ? 'Create product' : 'Save' ?></button>
</div>
