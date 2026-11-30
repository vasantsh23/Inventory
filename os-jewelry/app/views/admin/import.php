<?php /** Variables: $runs, $counts */ ?>
<div class="adm-grid adm-grid--halves">
  <form class="adm-card" method="post" action="<?= e(url('admin/import')) ?>" enctype="multipart/form-data">
    <?= Admin::field() ?>
    <div class="adm-card__head"><h2><?= icon('upload', 17) ?> Bulk import / update</h2></div>
    <div class="adm-card__body adm-form">
      <p class="muted" style="margin:0">Upload a spreadsheet in the catalogue layout (21 columns, see the template). Existing style numbers are updated, new ones are added. You see a <b>preview</b> first – nothing changes until you confirm.</p>
      <label class="adm-field"><span>Spreadsheet (.xlsx or .csv)</span><input type="file" name="sheet" accept=".xlsx,.csv" required></label>
      <label class="adm-field"><span>Images (optional .zip)</span><input type="file" name="zip" accept=".zip"><small>One folder per style number (<span class="mono">CE17735/1.png</span>) or files named <span class="mono">CE17735-1.png</span>. Otherwise the image URLs in the IMAGE columns are used.</small></label>
      <label class="adm-check"><input type="checkbox" name="with_images" value="1" checked> Import images (replaces the images of the rows that have images)</label>
      <label class="adm-check"><input type="checkbox" name="restore" value="1" checked> Restore style numbers from the trash when they are in the file</label>
    </div>
    <div class="adm-card__foot">
      <a class="adm-btn adm-btn--ghost" href="<?= e(url('admin/export/xlsx?template=1')) ?>" style="margin-right:auto"><?= icon('download', 14) ?> Download template</a>
      <button class="adm-btn adm-btn--primary" type="submit">Upload &amp; preview</button>
    </div>
  </form>

  <div class="adm-form" style="gap:20px">
    <section class="adm-card">
      <div class="adm-card__head"><h2><?= icon('download', 17) ?> Export</h2></div>
      <div class="adm-card__body adm-form">
        <p class="muted" style="margin:0">All <?= number_format($counts['styles']) ?> style numbers (without the trash) in the same layout, with links to the images. Edit the file and import it again to update in bulk.</p>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
          <a class="adm-btn" href="<?= e(url('admin/export/xlsx')) ?>"><?= icon('download', 14) ?> Excel (.xlsx)</a>
          <a class="adm-btn" href="<?= e(url('admin/export/csv')) ?>"><?= icon('download', 14) ?> CSV</a>
        </div>
      </div>
    </section>

    <form class="adm-card" method="post" action="<?= e(url('admin/import/delete')) ?>" data-confirm="Move these style numbers to the trash?">
      <?= Admin::field() ?>
      <div class="adm-card__head"><h2><?= icon('trash', 17) ?> Bulk delete</h2></div>
      <div class="adm-card__body adm-form">
        <label class="adm-field"><span>Style numbers</span><textarea name="styles" rows="4" class="mono" placeholder="CE17735&#10;CE17770, CR19345 …"></textarea><small>One per line or separated by commas. They go to the trash and can be restored.</small></label>
      </div>
      <div class="adm-card__foot"><button class="adm-btn adm-btn--danger" type="submit"><?= icon('trash', 14) ?> Move to trash</button></div>
    </form>
  </div>
</div>

<section class="adm-card">
  <div class="adm-card__head"><h2>Import history</h2></div>
  <?php if (!$runs): ?>
    <p class="adm-empty">No imports yet.</p>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Date</th><th>File</th><th>By</th><th>Result</th></tr></thead>
      <tbody>
        <?php foreach ($runs as $r): $s = json_decode((string)$r['stats_json'], true) ?: []; ?>
          <tr>
            <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['started_at']))) ?></td>
            <td class="mono"><?= e($r['source']) ?></td>
            <td><?= e($r['email'] ?: 'installer') ?></td>
            <td><small>
              <?php if (isset($s['created'])): ?>
                <?= (int)$s['created'] ?> new · <?= (int)$s['updated'] ?> updated · <?= (int)$s['unchanged'] ?> unchanged<?= !empty($s['restored']) ? ' · ' . (int)$s['restored'] . ' restored' : '' ?><?= !empty($s['images']) ? ' · ' . (int)$s['images'] . ' images' : '' ?><?= !empty($s['errors']) ? ' · <b style="color:var(--a-danger)">' . (int)$s['errors'] . ' errors</b>' : '' ?>
              <?php elseif (isset($s['products_new'])): ?>
                First import: <?= (int)$s['products_new'] ?> new · <?= (int)$s['products_updated'] ?> updated · <?= (int)($s['images'] ?? 0) ?> images
              <?php else: ?>—<?php endif; ?>
            </small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
