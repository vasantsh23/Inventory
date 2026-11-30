<?php /** Variables: $c, $errors, $tops, $stats */ $isNew = empty($c['id']); ?>
<?php if ($errors): ?><ul class="adm-errors" role="alert"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul><?php endif; ?>
<form method="post" action="<?= e(url($isNew ? 'admin/categories/new' : 'admin/categories/' . $c['id'])) ?>" enctype="multipart/form-data" data-dirty-check>
  <?= Admin::field() ?>
  <div class="adm-grid adm-grid--2">
    <section class="adm-card">
      <div class="adm-card__head"><h2><?= $isNew ? 'New category' : 'Category details' ?></h2></div>
      <div class="adm-card__body adm-form">
        <div class="adm-form-grid">
          <label class="adm-field"><span>Name *</span><input type="text" name="name" id="catName" value="<?= e($c['name']) ?>" required maxlength="120"></label>
          <label class="adm-field"><span>URL slug</span><input type="text" name="slug" value="<?= e($c['slug']) ?>" maxlength="120" data-slug-from="#catName" pattern="[a-z0-9\-]*"><small>Part of the address, e.g. /jewellery/rings/<b>three-stone-rings</b></small></label>
          <label class="adm-field adm-field--full"><span>Level</span>
            <select name="parent_id">
              <option value="">Main category (top level)</option>
              <?php foreach ($tops as $t): ?><option value="<?= $t['id'] ?>"<?= (int)$c['parent_id'] === (int)$t['id'] ? ' selected' : '' ?>>Collection inside “<?= e($t['name']) ?>”</option><?php endforeach; ?>
            </select>
            <small>Products are always placed in a collection (second level).</small>
          </label>
        </div>
        <label class="adm-field"><span>Description</span><textarea name="description" rows="4"><?= e($c['description']) ?></textarea><small>Shown under the title on the category page.</small></label>
        <p class="adm-section-title">Search engines</p>
        <label class="adm-field"><span>SEO title</span><input type="text" name="seo_title" value="<?= e($c['seo_title']) ?>" maxlength="200" placeholder="<?= e($c['name']) ?>"></label>
        <label class="adm-field"><span>SEO description</span><textarea name="seo_description" rows="2" maxlength="320"><?= e($c['seo_description']) ?></textarea></label>
        <label class="adm-check"><input type="checkbox" name="is_visible" value="1"<?= !empty($c['is_visible']) ? ' checked' : '' ?>> Visible on the website</label>
      </div>
      <div class="adm-card__foot">
        <?php if (!$isNew): ?><button type="submit" form="delCat" class="adm-btn adm-btn--danger" style="margin-right:auto"<?= ($stats['subs'] || $stats['designs']) ? ' disabled title="Only empty categories can be deleted"' : '' ?>><?= icon('trash', 14) ?> Delete</button><?php endif; ?>
        <button type="submit" class="adm-btn adm-btn--primary"><?= $isNew ? 'Create' : 'Save' ?></button>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>Image</h2></div>
      <div class="adm-card__body adm-form">
        <img src="<?= !empty($c['path_medium']) ? e(url($c['path_medium'])) : '' ?>" alt="" width="500" height="500" data-picker-preview
             style="border-radius:10px;border:1px solid var(--a-border);aspect-ratio:1;object-fit:cover;height:auto"<?= empty($c['path_medium']) ? ' hidden' : '' ?>>
        <?php if (empty($c['path_medium'])): ?><p class="muted" style="margin:0" data-picker-empty>No image yet.</p><?php endif; ?>
        <input type="hidden" name="library_image_id" value="" data-picker-input>
        <button type="button" class="adm-btn adm-btn--sm" data-media-picker data-target="[data-picker-input]" data-preview="[data-picker-preview]" data-title="Choose the category image"><?= icon('image', 14) ?> Choose from library</button>
        <?php if (!empty($c['path_medium'])): ?><label class="adm-check"><input type="checkbox" name="remove_image" value="1"> Remove image</label><?php endif; ?>
        <label class="adm-field"><span><?= empty($c['path_medium']) ? 'Upload image' : 'Replace image' ?></span><input type="file" name="image" accept="image/png,image/jpeg,image/webp"><small>Used on the home page tiles, the menu and collection chips. Square works best.</small></label>
        <?php if ($stats): ?><p class="adm-kv" style="margin:0"><span>Collections <b><?= $stats['subs'] ?></b></span><span>Products <b><?= $stats['designs'] ?></b></span></p><?php endif; ?>
      </div>
    </section>
  </div>
</form>
<?php if (!$isNew): ?><form id="delCat" method="post" action="<?= e(url('admin/categories/' . $c['id'] . '/delete')) ?>" data-confirm="Delete “<?= e($c['name']) ?>”?"><?= Admin::field() ?></form><?php endif; ?>
