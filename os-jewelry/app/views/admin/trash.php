<?php /** Deleted style numbers. Variables: $rows */ ?>
<section class="adm-card">
  <?php if (!$rows): ?>
    <p class="adm-empty">The trash is empty.</p>
  <?php else: ?>
  <form method="post" action="<?= e(url('admin/trash/bulk')) ?>" data-bulk-form>
    <?= Admin::field() ?>
    <div class="adm-bulk">
      <span><b data-selected-count>0</b> selected</span>
      <select name="action" aria-label="Action"><option value="">Choose action…</option><option value="restore">Restore</option><option value="purge">Delete permanently</option></select>
      <button class="adm-btn adm-btn--sm adm-btn--primary" type="submit">Apply</button>
      <span class="muted" style="margin-left:auto">Deleted style numbers are hidden from the website. Restore them or delete them permanently.</span>
    </div>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th class="adm-col-check"><input type="checkbox" data-check-all aria-label="Select all"></th><th>Style</th><th>Product</th><th>Carat</th><th>Deleted</th><th class="adm-col-actions"></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-row-check aria-label="Select <?= e($r['style_no']) ?>"></td>
              <td><div class="adm-title-cell" style="min-width:0"><?php if ($r['thumb']): ?><img class="adm-thumb" src="<?= e(url($r['thumb'])) ?>" alt="" width="44" height="44" loading="lazy"><?php endif; ?><a class="mono" href="<?= e(url('admin/styles/' . $r['id'])) ?>"><?= e($r['style_no']) ?></a></div></td>
              <td><?= e($r['title']) ?></td>
              <td><?= e(ProductPage::ct((float)$r['carats'])) ?> ct</td>
              <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['deleted_at']))) ?></td>
              <td class="adm-col-actions">
                <button class="adm-btn adm-btn--sm" type="submit" name="action" value="restore" data-row-only>Restore</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </form>
  <?php endif; ?>
</section>
