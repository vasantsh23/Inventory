<?php /** Media library grid. Variables: $items, $total, $page, $pages, $filters, $stats */ $f = $filters; ?>
<div class="adm-stats">
  <div class="adm-stat"><span>Images</span><strong><?= number_format($stats['total']) ?></strong><small>each stored once, in 3 sizes</small></div>
  <a class="adm-stat" href="<?= e(url('admin/media?usage=unused')) ?>"><span>Not used</span><strong><?= number_format($stats['unused']) ?></strong><small>in the library, not on the website</small></a>
  <div class="adm-stat"><span>Disk space</span><strong><?= e($stats['mb']) ?> MB</strong><small>WebP files in uploads/images</small></div>
</div>

<form class="adm-card" method="post" action="<?= e(url('admin/media/upload')) ?>" enctype="multipart/form-data">
  <?= Admin::field() ?>
  <div class="adm-card__body media-upload">
    <div class="adm-drop" data-drop>
      <?= icon('upload', 24) ?>
      <span>Drop images here or <label class="pe-link"><input type="file" name="images[]" accept="image/png,image/jpeg,image/webp,image/gif" multiple hidden data-media-files>choose files</label></span>
      <small>PNG, JPG, WebP or GIF · max. 20 MB each · converted to WebP (1000 / 500 / 160 px) · identical files are stored only once</small>
      <span class="media-upload__chosen muted" data-media-chosen></span>
    </div>
    <div class="media-upload__opts">
      <label class="adm-field"><span>Attach to style numbers (optional)</span><input type="text" name="styles" class="mono" placeholder="CE17735, CE17770 …"><small>Leave empty to keep the images in the library only.</small></label>
      <button type="submit" class="adm-btn adm-btn--primary"><?= icon('upload', 15) ?> Upload</button>
    </div>
  </div>
</form>

<section class="adm-card">
  <form class="adm-toolbar" method="get" action="<?= e(url('admin/media')) ?>">
    <label class="adm-search"><?= icon('search', 15) ?><input class="adm-input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="File name, alt text or style number" aria-label="Search"></label>
    <select name="usage" data-autosubmit aria-label="Usage">
      <?php foreach (['' => 'All images', 'used' => 'Used on the website', 'unused' => 'Not used', 'categories' => 'Category images'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['usage'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <select name="tone" data-autosubmit aria-label="Metal tone">
      <?php foreach (['' => 'Any metal tone', 'yellow' => 'Yellow metal', 'white' => 'White metal', 'rose' => 'Rose metal'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['tone'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <select name="sort" data-autosubmit aria-label="Sort">
      <?php foreach (['newest' => 'Newest first', 'oldest' => 'Oldest first', 'name' => 'File name', 'most' => 'Most used'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <button class="adm-btn" type="submit">Filter</button>
    <?php if ($f['q'] || $f['usage'] || $f['tone']): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('admin/media')) ?>">Reset</a><?php endif; ?>
  </form>

  <form method="post" action="<?= e(url('admin/media/bulk')) ?>" data-bulk-form>
    <?= Admin::field() ?>
    <div class="adm-bulk">
      <label class="adm-check"><input type="checkbox" data-check-all> <span><b data-selected-count>0</b> selected</span></label>
      <select name="action" aria-label="Bulk action" data-media-action>
        <option value="">Choose action…</option>
        <option value="attach">Attach to style numbers…</option>
        <option value="keep">Keep in library</option>
        <option value="unkeep">Don't keep when unused</option>
        <option value="tone-yellow">Metal tone: yellow</option>
        <option value="tone-white">Metal tone: white</option>
        <option value="tone-rose">Metal tone: rose</option>
        <option value="delete">Delete (unused only)</option>
      </select>
      <input type="text" name="styles" class="adm-input mono" placeholder="CE17735, CE17770 …" data-media-styles hidden style="min-width:220px;height:32px">
      <button class="adm-btn adm-btn--sm adm-btn--primary" type="submit">Apply</button>
      <span class="muted" style="margin-left:auto"><?= number_format($total) ?> image<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <?php if (!$items): ?>
      <p class="adm-empty">No images match these filters.</p>
    <?php else: ?>
    <div class="media-grid">
      <?php foreach ($items as $im): $uses = (int)$im['uses'] + (int)$im['cat_uses']; ?>
        <div class="media-tile<?= $uses ? '' : ' is-unused' ?>">
          <label class="media-tile__check" title="Select"><input type="checkbox" name="ids[]" value="<?= (int)$im['id'] ?>" data-row-check aria-label="Select image <?= (int)$im['id'] ?>"></label>
          <a class="media-tile__img" href="<?= e(url('admin/media/' . $im['id'])) ?>"><img src="<?= e(url($im['path_medium'])) ?>" alt="<?= e($im['alt'] ?: $im['original_name']) ?>" loading="lazy" width="500" height="500"></a>
          <div class="media-tile__meta">
            <span class="media-tile__name" title="<?= e($im['original_name']) ?>"><?= e($im['first_style'] ?: ($im['original_name'] ?: 'Image ' . $im['id'])) ?></span>
            <span class="media-tile__info">
              <?php if ($uses): ?><span class="adm-badge adm-badge--ok" title="Used by <?= (int)$im['uses'] ?> style number(s)<?= $im['cat_uses'] ? ' and ' . (int)$im['cat_uses'] . ' categories' : '' ?>"><?= $uses ?>×</span>
              <?php else: ?><span class="adm-badge adm-badge--warn">unused</span><?php endif; ?>
              <span class="media-tone media-tone--<?= e($im['tone'] ?: 'white') ?>" title="Metal tone: <?= e($im['tone'] ?: 'white') ?>"></span>
            </span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </form>
  <?= View::capture('admin/_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'per' => 60]) ?>
</section>
