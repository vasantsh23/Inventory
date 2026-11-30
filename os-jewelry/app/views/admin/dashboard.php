<?php /** Variables: $stats, $latest, $lastImport, $mailReady */ ?>
<?php if (!$mailReady): ?>
  <div class="adm-flash adm-flash--warning" style="margin:0">E-mail is not set up yet: enquiries are saved, but the e-mails are only stored in <span class="mono">storage/mail/</span>. Add the Postmark token and sender under <a href="<?= e(url('admin/settings')) ?>">Settings</a>.</div>
<?php endif; ?>
<?php if (setting('gold_price_error', '') !== ''): ?>
  <div class="adm-flash adm-flash--warning" style="margin:0">The gold price could not be updated (<?= e(setting('gold_price_error')) ?>). Prices use the last price from <?= setting('gold_price_updated') ? e(date('d/m/Y H:i', strtotime(setting('gold_price_updated')))) : 'before' ?>. <a href="<?= e(url('admin/pricing')) ?>">Check Pricing</a>.</div>
<?php endif; ?>
<?php if ($stats['mail_failed']): ?>
  <div class="adm-flash adm-flash--error" style="margin:0"><?= $stats['mail_failed'] ?> enquiry e-mail(s) failed to send. <a href="<?= e(url('admin/enquiries?mail=failed')) ?>">Show them</a> – you can re-send from the enquiry page.</div>
<?php endif; ?>

<div class="adm-stats">
  <a class="adm-stat<?= $stats['enq_new'] ? ' adm-stat--alert' : '' ?>" href="<?= e(url('admin/enquiries?status=new')) ?>"><span>New enquiries</span><strong><?= $stats['enq_new'] ?></strong><small><?= $stats['enq_week'] ?> in the last 7 days · <?= $stats['enq_total'] ?> total</small></a>
  <a class="adm-stat" href="<?= e(url('admin/products')) ?>"><span>Products (designs)</span><strong><?= number_format($stats['designs']) ?></strong><small><?= $stats['designs_hidden'] ?> hidden</small></a>
  <a class="adm-stat" href="<?= e(url('admin/products')) ?>"><span>Style numbers</span><strong><?= number_format($stats['styles']) ?></strong><small><?= $stats['styles_hidden'] ?> hidden · <?= $stats['no_images'] ?> without images</small></a>
  <a class="adm-stat" href="<?= e(url('admin/categories')) ?>"><span>Collections</span><strong><?= $stats['categories'] ?></strong><small>in <?= count(Catalog::tree()) ?> categories</small></a>
  <a class="adm-stat" href="<?= e(url('admin/trash')) ?>"><span>Trash</span><strong><?= $stats['trash'] ?></strong><small>deleted style numbers</small></a>
</div>

<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <div class="adm-card__head"><h2>Latest enquiries</h2><a class="adm-btn adm-btn--sm" href="<?= e(url('admin/enquiries')) ?>">All enquiries</a></div>
    <?php if (!$latest): ?>
      <p class="adm-empty">No enquiries yet.</p>
    <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>Reference</th><th>Customer</th><th>Type</th><th class="num">Pieces</th><th>Status</th><th>Received</th></tr></thead>
        <tbody>
          <?php foreach ($latest as $e): ?>
            <tr>
              <td><a class="mono" href="<?= e(url('admin/enquiries/' . $e['id'])) ?>"><?= e($e['reference']) ?></a></td>
              <td><?= e($e['name']) ?><br><small class="muted"><?= e($e['email']) ?></small></td>
              <td><?= e(AdminEnquiryController::TYPES[$e['type']] ?? $e['type']) ?></td>
              <td class="num"><?= (int)$e['items'] ?></td>
              <td><?= AdminEnquiryController::statusBadge($e['status']) ?></td>
              <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($e['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <section class="adm-card">
    <div class="adm-card__head"><h2>Quick links</h2></div>
    <ul class="adm-list">
      <li><a href="<?= e(url('admin/products/new')) ?>"><?= icon('plus', 15) ?> Add a product</a></li>
      <li><a href="<?= e(url('admin/import')) ?>"><?= icon('upload', 15) ?> Bulk import / export</a></li>
      <li><a href="<?= e(url('admin/categories')) ?>"><?= icon('list', 15) ?> Edit categories</a></li>
      <li><a href="<?= e(url('admin/settings')) ?>"><?= icon('settings', 15) ?> Prices &amp; e-mail settings</a></li>
      <li><span class="muted">Gold price</span><b><?= e(Pricing::money((float)setting('gold_price_24k', 105), 'EUR')) ?> / g (24K)</b></li>
      <li><span class="muted">Exchange rates</span><b><?= setting('fx_rates_date') ? e(date('d/m/Y', strtotime(setting('fx_rates_date')))) : '—' ?></b></li>
      <li><span class="muted">Last import</span><b><?= $lastImport ? e(date('d/m/Y H:i', strtotime($lastImport['started_at']))) . ' · ' . e($lastImport['source']) : '—' ?></b></li>
    </ul>
  </section>
</div>
