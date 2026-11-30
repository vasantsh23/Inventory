<?php /** Variables: $rows, $total, $page, $pages, $filters, $counts */ $f = $filters; ?>
<section class="adm-card">
  <nav class="adm-tabs" aria-label="Status">
    <a href="<?= e(url('admin/enquiries')) ?>" class="<?= $f['status'] === '' ? 'is-active' : '' ?>">All<b><?= array_sum($counts) ?></b></a>
    <?php foreach (AdminEnquiryController::STATUSES as $k => $l): ?>
      <a href="<?= e(url('admin/enquiries?status=' . $k)) ?>" class="<?= $f['status'] === $k ? 'is-active' : '' ?>"><?= e($l) ?><b><?= $counts[$k] ?? 0 ?></b></a>
    <?php endforeach; ?>
  </nav>
  <form class="adm-toolbar" method="get" action="<?= e(url('admin/enquiries')) ?>">
    <?php if ($f['status']): ?><input type="hidden" name="status" value="<?= e($f['status']) ?>"><?php endif; ?>
    <label class="adm-search"><?= icon('search', 15) ?><input class="adm-input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Reference, name, e-mail, style number…" aria-label="Search"></label>
    <select name="type" data-autosubmit aria-label="Type"><option value="">All types</option><?php foreach (AdminEnquiryController::TYPES as $k => $l): ?><option value="<?= $k ?>"<?= $f['type'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <label class="adm-kv">From <input class="adm-input" type="date" name="from" value="<?= e($f['from']) ?>" style="min-width:0"></label>
    <label class="adm-kv">to <input class="adm-input" type="date" name="to" value="<?= e($f['to']) ?>" style="min-width:0"></label>
    <button class="adm-btn" type="submit">Filter</button>
    <?php if ($f['q'] || $f['type'] || $f['from'] || $f['to']): ?><a class="adm-btn adm-btn--ghost" href="<?= e(url('admin/enquiries' . ($f['status'] ? '?status=' . $f['status'] : ''))) ?>">Reset</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <p class="adm-empty">No enquiries found.</p>
  <?php else: ?>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead><tr><th>Reference</th><th>Received</th><th>Customer</th><th>Type</th><th class="num">Pieces</th><th>Status</th><th>E-mail</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><a class="mono" href="<?= e(url('admin/enquiries/' . $r['id'])) ?>"><b><?= e($r['reference']) ?></b></a></td>
            <td class="nowrap"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></td>
            <td><?= e($r['name']) ?><br><small class="muted"><?= e($r['email']) ?><?= $r['country'] ? ' · ' . e($r['country']) : '' ?></small></td>
            <td><?= e(AdminEnquiryController::TYPES[$r['type']] ?? $r['type']) ?><?= $r['preferred_date'] ? '<br><small class="muted">' . e(date('d/m/Y', strtotime($r['preferred_date']))) . '</small>' : '' ?></td>
            <td class="num"><?= (int)$r['pieces'] ?></td>
            <td><?= AdminEnquiryController::statusBadge($r['status']) ?></td>
            <td><?= ['sent' => '<span class="adm-badge adm-badge--ok">Sent</span>', 'failed' => '<span class="adm-badge adm-badge--danger">Failed</span>', 'saved' => '<span class="adm-badge adm-badge--warn" title="Postmark not configured">Saved only</span>'][$r['mail_status']] ?? '<span class="adm-badge">' . e($r['mail_status']) . '</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
  <?= View::capture('admin/_pager', ['page' => $page, 'pages' => $pages, 'total' => $total, 'per' => 30]) ?>
</section>
