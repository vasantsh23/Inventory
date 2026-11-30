<?php
/**
 * Spreadsheet editor. The grid itself is built by assets/js/admin-sheet.js from the JSON below.
 * Variables: $rows, $total, $page, $pages, $size, $sizes, $filters, $collections, $lists
 */
$f = $filters;
$datalist = function (string $id, array $options): string {
    $h = '<datalist id="' . $id . '">';
    foreach ($options as $o) {
        $h .= '<option value="' . e($o) . '">';
    }
    return $h . '</datalist>';
};
?>
<section class="adm-card sheet-card">
  <form class="adm-toolbar" method="get" action="<?= e(url('admin/products/sheet')) ?>">
    <label class="adm-search"><?= icon('search', 15) ?><input class="adm-input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Search style no., product group, stone, title" aria-label="Search"></label>
    <select name="collection" data-autosubmit aria-label="Collection">
      <option value="">All collections</option>
      <?php foreach ($collections as $c): ?><option value="<?= e($c['name']) ?>"<?= $f['collection'] === $c['name'] ? ' selected' : '' ?>><?= e(title_case($c['name'])) ?></option><?php endforeach; ?>
    </select>
    <select name="size" data-autosubmit aria-label="Rows per page">
      <?php foreach ($sizes as $s): ?><option value="<?= $s ?>"<?= $size === $s ? ' selected' : '' ?>><?= $s ? $s . ' rows' : 'All rows' ?></option><?php endforeach; ?>
    </select>
    <button class="adm-btn" type="submit">Filter</button>
    <?php if ($f['q'] || $f['collection']): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('admin/products/sheet')) ?>">Reset</a><?php endif; ?>
  </form>

  <div class="sheet-bar">
    <button type="button" class="adm-btn adm-btn--sm" data-sheet-add><?= icon('plus', 14) ?> Add row</button>
    <button type="button" class="adm-btn adm-btn--sm adm-btn--danger" data-sheet-trash disabled><?= icon('trash', 14) ?> Move selected to trash</button>
    <span class="sheet-bar__info muted"><?= number_format($total) ?> style number<?= $total === 1 ? '' : 's' ?><?= $pages > 1 ? " · page $page of $pages" : '' ?> · <span data-sheet-status>No changes</span></span>
    <button type="button" class="adm-btn adm-btn--sm adm-btn--ghost" data-sheet-discard disabled>Discard</button>
    <button type="button" class="adm-btn adm-btn--sm adm-btn--primary" data-sheet-save disabled><?= icon('check', 14) ?> Save changes</button>
  </div>

  <div class="sheet-wrap" data-sheet-wrap>
    <table class="sheet" data-sheet aria-label="Products spreadsheet">
      <thead></thead>
      <tbody></tbody>
    </table>
  </div>

  <div class="sheet-help muted">
    <b>Keys:</b> ↑ ↓ / Enter move between rows · Tab moves right · Esc undoes the cell · Ctrl+S saves ·
    <b>Paste</b> a block copied from Excel / the CSV into any cell to fill several cells and rows at once ·
    Rows with the same PRODUCT GROUP + STONE + SIDE STONE form one product on the website · COLLECTION decides where it is shown.
  </div>
  <?= View::capture('admin/_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'per' => $size ?: max(1, $total)]) ?>
</section>

<?= $datalist('dl-collection', array_column($collections, 'name')) ?>
<?= $datalist('dl-product_group', $lists['product_group']) ?>
<?= $datalist('dl-jewellery_type', $lists['jewellery_type']) ?>
<?= $datalist('dl-setting', $lists['setting']) ?>
<?= $datalist('dl-stone', $lists['stone']) ?>
<?= $datalist('dl-x_type', $lists['x_type']) ?>
<?= $datalist('dl-x_type_name', $lists['x_type_name']) ?>

<script type="application/json" id="sheetData"><?= json_encode([
    'rows' => $rows,
    'saveUrl' => url('admin/products/sheet'),
    'editUrl' => url('admin/products/'),
    'styleUrl' => url('admin/styles/'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset('assets/js/admin-sheet.js')) ?>" defer></script>
