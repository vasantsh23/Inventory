<?php /** Variables: $tops, $collections, $tree */
$row = function (array $c, bool $isSub, int $i, int $count) {
    $id = (int)$c['id'];
    $h = '<tr id="cat-' . $id . '" class="' . ($isSub ? 'adm-tree-sub' : '') . ($c['is_visible'] ? '' : ' is-hidden') . '">';
    $h .= '<td><div class="adm-title-cell" style="min-width:220px">'
        . ($c['path_thumb'] ? '<img class="adm-thumb" src="' . e(url($c['path_thumb'])) . '" alt="" width="44" height="44" loading="lazy">' : '<span class="adm-thumb"></span>')
        . '<div><a href="' . e(url('admin/categories/' . $id)) . '"' . ($isSub ? '' : ' style="font-size:15px"') . '>' . e($c['name']) . '</a><small class="mono">/' . e($c['slug']) . '</small></div></div></td>';
    $h .= '<td class="num">' . (int)$c['designs'] . '</td>';
    $h .= '<td><small class="muted">' . ($isSub ? e(title_case((string)$c['collections'])) : '') . '</small></td>';
    $h .= '<td><form method="post" action="' . e(url('admin/categories/' . $id . '/toggle')) . '" class="adm-inline">' . Admin::field()
        . '<button type="submit" class="adm-toggle adm-toggle--' . ($c['is_visible'] ? 'on' : 'off') . '">' . icon($c['is_visible'] ? 'eye' : 'eye-off', 13) . ' ' . ($c['is_visible'] ? 'Visible' : 'Hidden') . '</button></form></td>';
    $h .= '<td class="adm-col-actions"><form method="post" action="' . e(url('admin/categories/' . $id . '/move')) . '" class="adm-inline">' . Admin::field()
        . '<button class="adm-btn adm-btn--sm adm-btn--icon" name="dir" value="up" aria-label="Move up"' . ($i === 0 ? ' disabled' : '') . '><span style="transform:rotate(90deg);display:flex">' . icon('chev-left', 13) . '</span></button> '
        . '<button class="adm-btn adm-btn--sm adm-btn--icon" name="dir" value="down" aria-label="Move down"' . ($i === $count - 1 ? ' disabled' : '') . '><span style="transform:rotate(90deg);display:flex">' . icon('chev-right', 13) . '</span></button></form> '
        . ($isSub ? '' : '<a class="adm-btn adm-btn--sm" href="' . e(url('admin/categories/new?parent=' . $id)) . '">' . icon('plus', 13) . ' Collection</a> ')
        . '<a class="adm-btn adm-btn--sm" href="' . e(url('admin/categories/' . $id)) . '">' . icon('edit', 13) . ' Edit</a></td>';
    return $h . '</tr>';
};
?>
<section class="adm-card">
  <div class="adm-card__head"><h2>Category tree</h2><span class="muted">Main categories with their collections (sub-categories). The order here is the order on the website.</span></div>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Name</th><th class="num">Products</th><th>Catalogue collections</th><th>Status</th><th class="adm-col-actions"></th></tr></thead>
      <tbody>
        <?php foreach ($tops as $ti => $t): ?>
          <?= $row($t, false, $ti, count($tops)) ?>
          <?php foreach ($t['subs'] as $si => $s): ?><?= $row($s, true, $si, count($t['subs'])) ?><?php endforeach; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<form class="adm-card" id="mapping" method="post" action="<?= e(url('admin/categories/collections')) ?>">
  <?= Admin::field() ?>
  <div class="adm-card__head"><h2>Catalogue collections</h2><span class="muted">Which website collection each value of the spreadsheet's COLLECTION column belongs to.</span></div>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Catalogue collection</th><th class="num">Style numbers</th><th>Shown in</th></tr></thead>
      <tbody>
        <?php foreach ($collections as $k): ?>
          <tr>
            <td class="mono"><?= e($k['name']) ?></td>
            <td class="num"><?= (int)$k['styles'] ?></td>
            <td>
              <select class="adm-input" name="collections[<?= e($k['name']) ?>]" style="max-width:320px">
                <option value="">— not shown —</option>
                <?php foreach ($tree as $t): ?><optgroup label="<?= e($t['name']) ?>"><?php foreach ($t['subs'] as $s): ?><option value="<?= $s['id'] ?>"<?= (int)$k['category_id'] === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
              </select>
            </td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td><input class="adm-input mono" type="text" name="new_name" placeholder="NEW COLLECTION NAME" style="max-width:280px;text-transform:uppercase"></td>
          <td class="num muted">new</td>
          <td>
            <select class="adm-input" name="new_category" style="max-width:320px">
              <option value="">Choose…</option>
              <?php foreach ($tree as $t): ?><optgroup label="<?= e($t['name']) ?>"><?php foreach ($t['subs'] as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
            </select>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="adm-card__foot"><span class="muted" style="margin-right:auto">Changing a mapping moves the products of that collection.</span><button class="adm-btn adm-btn--primary" type="submit">Save mapping</button></div>
</form>
