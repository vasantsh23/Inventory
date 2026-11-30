<?php
/** One style number (new or existing). Variables: $s, $design, $errors, $images, $collections, $groups, $lists */
$isNew = empty($s['id']);
$action = $isNew ? url('admin/products/new') : url('admin/styles/' . $s['id']);
$v = fn($k) => e((string)($s[$k] ?? ''));
$listInput = function (string $name, string $label, array $options, bool $required = false, string $help = '') use ($v): string {
    $id = 'dl-' . $name;
    $h = '<label class="adm-field"><span>' . e($label) . ($required ? ' *' : '') . '</span><input type="text" name="' . $name . '" value="' . $v($name) . '" list="' . $id . '"' . ($required ? ' required' : '') . ' autocomplete="off">';
    $h .= $help !== '' ? '<small>' . e($help) . '</small>' : '';
    $h .= '<datalist id="' . $id . '">';
    foreach ($options as $o) {
        $h .= '<option value="' . e($o) . '">';
    }
    return $h . '</datalist></label>';
};
$num = fn(string $name, string $label, bool $required = false, string $help = '') => '<label class="adm-field"><span>' . e($label) . ($required ? ' *' : '') . '</span><input type="number" step="any" min="0" name="' . $name . '" value="' . $v($name) . '"' . ($required ? ' required' : '') . '>' . ($help ? '<small>' . e($help) . '</small>' : '') . '</label>';
?>
<?php if (!empty($s['deleted_at'])): ?>
  <div class="adm-flash adm-flash--warning" style="margin:0">This style number is in the trash and not shown on the website. <a href="<?= e(url('admin/trash')) ?>">Go to the trash</a> to restore it.</div>
<?php endif; ?>
<?php if ($errors): ?>
  <ul class="adm-errors" role="alert"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="adm-form" data-dirty-check>
  <?= Admin::field() ?>
  <div class="adm-grid adm-grid--2">
    <section class="adm-card">
      <div class="adm-card__head"><h2><?= $isNew ? 'New style number' : 'Style data' ?></h2><?php if ($design): ?><span class="muted">Product: <a href="<?= e(url('admin/products/' . $design['id'])) ?>"><?= e($design['title']) ?></a></span><?php endif; ?></div>
      <div class="adm-card__body adm-form">
        <div class="adm-form-grid">
          <label class="adm-field"><span>Style number *</span><input type="text" name="style_no" value="<?= $v('style_no') ?>" required maxlength="40" class="mono" style="text-transform:uppercase"></label>
          <label class="adm-field"><span>Collection *</span>
            <select name="collection" required>
              <option value="">Choose…</option>
              <?php foreach ($collections as $c): ?><option value="<?= e($c['name']) ?>"<?= strtoupper((string)$s['collection']) === $c['name'] ? ' selected' : '' ?>><?= e(title_case($c['name'])) ?><?= $c['cat'] ? ' → ' . e($c['cat']) : ' (not mapped)' ?></option><?php endforeach; ?>
            </select>
            <small>Decides the category on the website.</small>
          </label>
          <?= $listInput('product_group', 'Product group', $groups, true, 'Style numbers with the same group, stone and side stone form one product.') ?>
          <?= $listInput('jewellery_type', 'Jewellery type', $lists['jewellery_type']) ?>
          <?= $listInput('stone', 'Stone (centre shape)', $lists['stone'], true) ?>
          <?= $listInput('side_stone', 'Side stone', $lists['stone'], false, 'Empty when there are no side stones.') ?>
          <?= $listInput('setting', 'Setting', $lists['setting']) ?>
          <?= $listInput('x_type', 'Style type / length', $lists['x_type'], false, 'e.g. PUSH BACK, SCREW BACK, 18 INCH') ?>
          <?= $listInput('x_type_name', 'Label for style type', $lists['x_type_name'], false, '"Style Type" or "Length"') ?>
        </div>
        <p class="adm-section-title">Carats &amp; gold weight</p>
        <div class="adm-form-grid adm-form-grid--4">
          <?= $num('carats', 'Centre carat', true) ?>
          <?= $num('total_carat', 'Total carat') ?>
        </div>
        <div class="adm-form-grid adm-form-grid--3">
          <?= $num('mp10', '10K gold (g)', true) ?>
          <?= $num('mp14', '14K gold (g)', true) ?>
          <?= $num('mp18', '18K gold (g)', true) ?>
        </div>
        <p class="adm-section-title">Optional</p>
        <div class="adm-form-grid">
          <label class="adm-field"><span>Product title override</span><input type="text" name="title" value="<?= $v('title') ?>" maxlength="200"><small>Rarely needed – the product title is set on the product.</small></label>
          <label class="adm-field"><span>Video URL</span><input type="url" name="video_url" value="<?= $v('video_url') ?>" placeholder="https://…/video.mp4"><small>MP4 shown in the product gallery.</small></label>
        </div>
        <label class="adm-check"><input type="checkbox" name="is_visible" value="1"<?= !empty($s['is_visible']) ? ' checked' : '' ?>> Visible on the website</label>
      </div>
      <div class="adm-card__foot">
        <?php if (!$isNew && empty($s['deleted_at'])): ?><button type="submit" form="trashStyle" class="adm-btn adm-btn--danger" style="margin-right:auto"><?= icon('trash', 14) ?> Move to trash</button><?php endif; ?>
        <button type="submit" class="adm-btn adm-btn--primary"><?= $isNew ? 'Create style number' : 'Save' ?></button>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Prices</h2></div>
      <div class="adm-card__body">
        <?php if (!$isNew && $s['mp18'] !== ''): $pr = Pricing::forProduct($s); ?>
          <dl class="adm-dl">
            <dt>10K</dt><dd><?= e(Pricing::money($pr['10K'], 'EUR')) ?></dd>
            <dt>14K</dt><dd><?= e(Pricing::money($pr['14K'], 'EUR')) ?></dd>
            <dt>18K</dt><dd><?= e(Pricing::money($pr['18K'], 'EUR')) ?></dd>
          </dl>
          <p class="muted" style="margin:12px 0 0">Calculated from the gold weight, carats and the formula under <a href="<?= e(url('admin/settings')) ?>">Settings</a>. Same price for yellow, white and rose gold.</p>
        <?php else: ?>
          <p class="muted" style="margin:0">Prices are calculated after saving.</p>
        <?php endif; ?>
      </div>
      <?php if ($isNew): ?>
        <div class="adm-card__body" style="border-top:1px solid var(--a-border)">
          <label class="adm-field"><span>Images</span><input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple><small>The first image becomes the main image. You can add more after saving.</small></label>
        </div>
      <?php endif; ?>
    </section>
  </div>
</form>

<?php if (!$isNew): ?>
<form id="trashStyle" method="post" action="<?= e(url('admin/styles/' . $s['id'] . '/delete')) ?>" data-confirm="Move <?= $v('style_no') ?> to the trash?"><?= Admin::field() ?></form>

<section class="adm-card" id="images">
  <div class="adm-card__head"><h2>Images (<?= count($images) ?>)</h2><span class="muted">The first image is the main image on the website.</span></div>
  <div class="adm-card__body adm-form">
    <?php if ($images): ?>
      <div class="adm-images">
        <?php foreach ($images as $i => $im): ?>
          <div class="adm-image<?= $i === 0 ? ' adm-image--main' : '' ?>">
            <a href="<?= e(url($im['path_large'])) ?>" target="_blank" rel="noopener"><img src="<?= e(url($im['path_medium'])) ?>" alt="Image <?= $i + 1 ?>" loading="lazy" width="500" height="500"></a>
            <div class="adm-image__bar">
              <span class="adm-image__pos"><?= $i === 0 ? '<b>Main</b>' : '#' . ($i + 1) ?> · <?= e($im['tone'] ?? '') ?></span>
              <form method="post" action="<?= e(url('admin/styles/' . $s['id'] . '/images/' . $im['id'])) ?>">
                <?= Admin::field() ?>
                <?php if ($i > 0): ?>
                  <button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="main" title="Make main image" aria-label="Make main image"><?= icon('star', 13) ?></button>
                  <button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="up" title="Move left" aria-label="Move left"><?= icon('chev-left', 13) ?></button>
                <?php endif; ?>
                <?php if ($i < count($images) - 1): ?><button class="adm-btn adm-btn--sm adm-btn--icon" name="action" value="down" title="Move right" aria-label="Move right"><?= icon('chev-right', 13) ?></button><?php endif; ?>
                <button class="adm-btn adm-btn--sm adm-btn--icon adm-btn--danger" name="action" value="remove" title="Remove" aria-label="Remove image" data-confirm="Remove this image from <?= $v('style_no') ?>?"><?= icon('trash', 13) ?></button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="adm-flash adm-flash--warning" style="margin:0">This style number has no images yet.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/styles/' . $s['id'] . '/images')) ?>" enctype="multipart/form-data">
      <?= Admin::field() ?>
      <div class="adm-drop" data-drop data-drop-auto>
        <?= icon('image', 26) ?>
        <span>Drop images here or</span>
        <label class="adm-btn adm-btn--sm"><input type="file" name="images[]" accept="image/png,image/jpeg,image/webp" multiple hidden> Choose files</label>
        <small>PNG, JPG or WebP, max. 20 MB each. Converted to WebP in 3 sizes automatically.</small>
      </div>
    </form>
  </div>
</section>
<?php endif; ?>
