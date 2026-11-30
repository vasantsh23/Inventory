<?php
/** E-mail to the shop (info@orionsnow.com). Variables: $enq, $items, $label */
$row = fn($k, $v) => $v === '' || $v === null ? '' : '<tr><td style="padding:4px 14px 4px 0;color:#888888;white-space:nowrap;vertical-align:top">' . e($k) . '</td><td style="padding:4px 0;color:#111111">' . $v . '</td></tr>';
ob_start(); ?>
<h1 style="margin:0 0 4px;font-size:21px;color:#111111">New <?= e(strtolower($label)) ?></h1>
<p style="margin:0 0 18px;color:#888888">Reference <strong style="color:#0B4195"><?= e($enq['reference']) ?></strong> · <?= e(date('d/m/Y H:i', strtotime($enq['created_at']))) ?></p>
<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;margin-bottom:18px">
  <?= $row('Name', e($enq['name'])) ?>
  <?= $row('E-mail', '<a href="mailto:' . e($enq['email']) . '" style="color:#0B4195">' . e($enq['email']) . '</a>') ?>
  <?= $row('Phone', $enq['phone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $enq['phone'])) . '" style="color:#0B4195">' . e($enq['phone']) . '</a>' : '') ?>
  <?= $row('Country', e($enq['country'])) ?>
  <?= $row('Contact by', e(EnquiryService::CONTACT_METHODS[$enq['contact_method']] ?? $enq['contact_method'])) ?>
  <?= $row('Preferred date', $enq['preferred_date'] ? e(date('l d/m/Y', strtotime($enq['preferred_date']))) : '') ?>
</table>
<?php if ($enq['message']): ?>
<div style="background:#f7f5f1;border-radius:8px;padding:14px 16px;margin-bottom:20px;font-size:14px;white-space:pre-line;color:#111111"><?= e($enq['message']) ?></div>
<?php endif; ?>
<?php if ($items): ?>
<h2 style="margin:0;font-size:16px;color:#111111"><?= count($items) ?> piece<?= count($items) > 1 ? 's' : '' ?></h2>
<?= View::capture('emails/_items', ['items' => $items]) ?>
<?php endif; ?>
<p style="font-size:13px;color:#888888">Reply to this e-mail to answer <?= e($enq['name']) ?> directly · <a href="<?= e(absolute_url('admin/enquiries/' . (int)$enq['id'])) ?>" style="color:#0B4195">Open in admin</a></p>
<?php
echo View::capture('emails/_layout', ['preheader' => "$label {$enq['reference']} from {$enq['name']}", 'body' => ob_get_clean()]);
