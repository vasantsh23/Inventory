<?php
/** Variables: $rows, $total, $page, $pages, $filters, $tree, $shapes */
$f = $filters;
$catSelect = function (string $name, int $selected, bool $topsSelectable, string $placeholder) use ($tree): string {
    $h = '<select name="' . $name . '"' . ($name === 'cat' ? ' data-autosubmit' : '') . '><option value="">' . e($placeholder) . '</option>';
    foreach ($tree as $t) {
        if ($topsSelectable) {
            $h .= '<option value="' . $t['id'] . '"' . ($selected === (int)$t['id'] ? ' selected' : '') . '>' . e($t['name']) . ' (all)</option>';
        }
        $h .= '<optgroup label="' . e($t['name']) . '">';
        foreach ($t['subs'] as $s) {
            $h .= '<option value="' . $s['id'] . '"' . ($selected === (int)$s['id'] ? ' selected' : '') . '>' . e($s['name']) . '</option>';
        }
        $h .= '</optgroup>';
    }
    return $h . '</select>';
};
$ct = fn($v) => ProductPage::ct((float)$v);
?>
<section class="adm-card">
  <form class="adm-toolbar" method="get" action="<?= e(url('admin/products')) ?>">
    <label class="adm-search"><?= icon('search', 15) ?><input class="adm-input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search title or style number" aria-label="Search"></label>
    <?= $catSelect('cat', (int)$f['cat'], true, 'All categories') ?>
    <select name="shape" data-autosubmit aria-label="Shape"><option value="">All shapes</option><?php foreach ($shapes as $s): ?><option value="<?= e($s) ?>"<?= $f['shape'] === $s ? ' selected' : '' ?>><?= e(title_case($s)) ?></option><?php endforeach; ?></select>
    <select name="vis" data-autosubmit aria-label="Status">
      <?php foreach (['' => 'All statuses', 'visible' => 'Visible', 'hidden' => 'Hidden', 'featured' => 'Featured', 'noimages' => 'Missing images'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['vis'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <select name="sort" data-autosubmit aria-label="Sort">
      <?php foreach (['category' => 'Sort: category', 'title' => 'Sort: title', 'newest' => 'Sort: newest', 'updated' => 'Sort: last changed'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <button class="adm-btn" type="submit">Filter</button>
    <?php if (array_filter([$f['q'], $f['cat'], $f['shape'], $f['vis']])): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('admin/products')) ?>">Reset</a><?php endif; ?>
  </form>

  <form method="post" action="<?= e(url('admin/products/bulk')) ?>" data-bulk-form>
    <?= Admin::field() ?>
    <div class="adm-bulk">
      <span><b data-selected-count>0</b> selected</span>
      <select name="action" aria-label="Bulk action">
        <option value="">Choose action…</option>
        <option value="show">Show on website</option>
        <option value="hide">Hide from website</option>
        <option value="feature">Mark as featured</option>
        <option value="unfeature">Remove featured</option>
        <option value="move">Move to collection…</option>
        <option value="trash">Move to trash</option>
      </select>
      <span data-bulk-extra hidden><?= $catSelect('category_id', 0, false, 'Choose collection…') ?></span>
      <button class="adm-btn adm-btn--sm adm-btn--primary" type="submit">Apply</button>
      <span class="muted" style="margin-left:auto"><?= number_format($total) ?> product<?= $total === 1 ? '' : 's' ?></span>
    </div>

    <?php if (!$rows): ?>
      <p class="adm-empty">No products match these filters.</p>
    <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr>
          <th class="adm-col-check"><input type="checkbox" data-check-all aria-label="Select all on this page"></th>
          <th>Product</th><th>Collection</th><th>Style numbers</th><th>Carat</th><th>Status</th><th class="adm-col-actions"></th>
        </tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $hidden = !$r['is_visible'] || !(int)$r['styles_visible']; ?>
            <tr class="<?= $hidden ? 'is-hidden' : '' ?>">
              <td><input type="checkbox" name="ids[]" value="<?= (int)$r['id'] ?>" data-row-check aria-label="Select <?= e($r['title']) ?>"></td>
              <td>
                <div class="adm-title-cell">
                  <?php if ($r['thumb']): ?><img class="adm-thumb" src="<?= e(url($r['thumb'])) ?>" alt="" loading="lazy" width="44" height="44"><?php else: ?><span class="adm-thumb" title="No image"></span><?php endif; ?>
                  <div><a href="<?= e(url('admin/products/' . $r['id'])) ?>"><?= e($r['title']) ?></a><small><?= e($r['product_group']) ?></small></div>
                </div>
              </td>
              <td><?= e($r['sub_name'] ?? '—') ?><br><small class="muted"><?= e($r['top_name'] ?? '') ?></small></td>
              <td><span class="mono"><?= e($r['style_list']) ?><?= $r['styles'] > 4 ? ' …' : '' ?></span><br><small class="muted"><?= (int)$r['styles'] ?> total<?= (int)$r['styles_visible'] < (int)$r['styles'] ? ' · ' . ((int)$r['styles'] - (int)$r['styles_visible']) . ' hidden' : '' ?></small></td>
              <td class="nowrap"><?= e($ct($r['ct_min'])) ?><?= $r['ct_max'] != $r['ct_min'] ? ' – ' . e($ct($r['ct_max'])) : '' ?> ct</td>
              <td class="nowrap">
                <?= $r['is_visible'] ? '<span class="adm-badge adm-badge--ok">Visible</span>' : '<span class="adm-badge adm-badge--off">Hidden</span>' ?>
                <?= $r['is_featured'] ? ' <span class="adm-badge adm-badge--new" title="Featured">' . icon('star', 11) . '</span>' : '' ?>
              </td>
              <td class="adm-col-actions">
                <a class="adm-btn adm-btn--sm" href="<?= e(url('admin/products/' . $r['id'])) ?>"><?= icon('edit', 13) ?> Edit</a>
                <?php if ($r['top_slug']): ?><a class="adm-btn adm-btn--sm adm-btn--icon" href="<?= e(url("jewellery/{$r['top_slug']}/{$r['sub_slug']}/{$r['slug']}")) ?>" target="_blank" rel="noopener" title="View on website" aria-label="View on website"><?= icon('external', 13) ?></a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </form>
  <?= View::capture('admin/_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'per' => 40]) ?>
</section>
