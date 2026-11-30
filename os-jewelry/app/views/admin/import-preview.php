<?php
/** Import preview. Variables: $imp, $rows, $show (changes|new|changed|unchanged|error|all) */
$c = $imp['counts'];
$filtered = array_values(array_filter($rows, function ($r) use ($show) {
    if ($show === 'all') return true;
    if ($show === 'changes') return in_array($r['status'], ['new', 'changed', 'error'], true);
    return $r['status'] === $show;
}));
$limit = 500;
$badge = ['new' => '<span class="adm-badge adm-badge--ok">New</span>', 'changed' => '<span class="adm-badge adm-badge--warn">Changed</span>',
          'unchanged' => '<span class="adm-badge adm-badge--off">Unchanged</span>', 'error' => '<span class="adm-badge adm-badge--danger">Error</span>'];
$todo = $c['new'] + $c['changed'];
?>
<section class="adm-card">
  <div class="adm-card__head">
    <h2><?= e($imp['name']) ?></h2>
    <span class="adm-kv"><span><b><?= $imp['total'] ?></b> rows</span><?php if ($imp['zip']): ?><span>ZIP: images for <b><?= (int)$imp['zip_styles'] ?></b> style numbers</span><?php endif; ?></span>
  </div>
  <div class="adm-card__body">
    <div class="adm-stats">
      <div class="adm-stat"><span>New</span><strong style="color:var(--a-ok)"><?= $c['new'] ?></strong><small>will be added</small></div>
      <div class="adm-stat"><span>Changed</span><strong style="color:var(--a-warn)"><?= $c['changed'] ?></strong><small>will be updated</small></div>
      <div class="adm-stat"><span>Unchanged</span><strong><?= $c['unchanged'] ?></strong><small><?= $imp['with_images'] ? 'images may still be updated' : 'skipped' ?></small></div>
      <div class="adm-stat"><span>Errors</span><strong style="color:var(--a-danger)"><?= $c['error'] ?></strong><small>will be skipped</small></div>
    </div>
  </div>
  <div class="adm-card__foot">
    <span class="muted" style="margin-right:auto">Images: <?= $imp['with_images'] ? 'imported' : 'not imported' ?> · trash: <?= $imp['restore'] ? 'restore listed style numbers' : 'leave as is' ?></span>
    <form method="post" action="<?= e(url('admin/import/cancel')) ?>" class="adm-inline"><?= Admin::field() ?><button class="adm-btn" type="submit">Cancel</button></form>
    <form method="post" action="<?= e(url('admin/import/apply')) ?>" class="adm-inline" data-confirm="Apply the import now? <?= $c['new'] ?> new and <?= $c['changed'] ?> changed style numbers.">
      <?= Admin::field() ?><button class="adm-btn adm-btn--primary" type="submit"<?= !$todo && !$imp['with_images'] ? ' disabled' : '' ?>>Apply import</button>
    </form>
  </div>
</section>

<section class="adm-card">
  <nav class="adm-tabs" aria-label="Show rows">
    <?php foreach (['changes' => 'To apply & errors', 'new' => 'New', 'changed' => 'Changed', 'unchanged' => 'Unchanged', 'error' => 'Errors', 'all' => 'All'] as $k => $l): ?>
      <a href="<?= e(url('admin/import?show=' . $k)) ?>" class="<?= $show === $k ? 'is-active' : '' ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!$filtered): ?>
    <p class="adm-empty">No rows in this view.</p>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th class="num">Line</th><th>Style</th><th>Status</th><th>Product group / stone</th><th>Collection</th><th>Details</th><th>Images</th></tr></thead>
      <tbody>
        <?php foreach (array_slice($filtered, 0, $limit) as $r): ?>
          <tr class="adm-preview-row--<?= e($r['status']) ?>">
            <td class="num muted"><?= (int)$r['line'] ?></td>
            <td class="mono"><b><?= e($r['style'] ?: '—') ?></b></td>
            <td><?= $badge[$r['status']] ?? '' ?></td>
            <td><small><?= e($r['group']) ?><br><?= e(title_case((string)$r['stone'])) ?></small></td>
            <td><small><?= e(title_case((string)$r['collection'])) ?></small></td>
            <td><small>
              <?php if ($r['errors']): ?><span style="color:var(--a-danger)"><?= e(implode(' · ', $r['errors'])) ?></span>
              <?php elseif ($r['status'] === 'changed'): ?><?= $r['deleted'] ? '<b>In the trash</b> · ' : '' ?><?= e(implode(', ', array_map(fn($f) => strtoupper(str_replace('_', ' ', $f)), $r['fields']))) ?>
              <?php elseif ($r['status'] === 'new'): ?>New style number<?php endif; ?>
            </small></td>
            <td><small><?= $r['images'] ? (int)$r['images'] . ' (' . ($r['imgsrc'] === 'zip' ? 'ZIP' : 'URL') . ')' : '—' ?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if (count($filtered) > $limit): ?><p class="adm-empty">Showing the first <?= $limit ?> of <?= count($filtered) ?> rows.</p><?php endif; ?>
  <?php endif; ?>
</section>
