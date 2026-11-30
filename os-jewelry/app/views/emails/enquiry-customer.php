<?php
/** Confirmation copy for the visitor. Variables: $enq, $items, $label */
ob_start(); ?>
<h1 style="margin:0 0 12px;font-size:21px;color:#111111">Thank you, <?= e($enq['name']) ?></h1>
<p style="margin:0 0 14px">We have received your <?= e(strtolower($label)) ?> and will reply within one working day<?= $enq['type'] === 'list' ? ' with availability, the final price and the delivery time' : '' ?>.</p>
<p style="margin:0 0 20px">Your reference: <strong style="color:#0B4195"><?= e($enq['reference']) ?></strong></p>
<?php if ($enq['type'] === 'appointment' && $enq['preferred_date']): ?>
<p style="margin:0 0 20px">Preferred date: <strong><?= e(date('l d/m/Y', strtotime($enq['preferred_date']))) ?></strong> (<?= e(EnquiryService::CONTACT_METHODS[$enq['contact_method']] ?? '') ?>). We will confirm the exact time.</p>
<?php endif; ?>
<?php if ($items): ?>
<h2 style="margin:0;font-size:16px;color:#111111">Your selection</h2>
<?= View::capture('emails/_items', ['items' => $items]) ?>
<?php endif; ?>
<?php if ($enq['message']): ?>
<p style="margin:0 0 6px;color:#888888;font-size:13px">Your message</p>
<div style="background:#f7f5f1;border-radius:8px;padding:14px 16px;margin-bottom:20px;font-size:14px;white-space:pre-line;color:#111111"><?= e($enq['message']) ?></div>
<?php endif; ?>
<p style="margin:0 0 6px">Questions in the meantime? Simply reply to this e-mail.</p>
<p style="margin:0 0 10px">Kind regards,<br><?= e(setting('site_name', 'Orion Snow')) ?></p>
<?php
echo View::capture('emails/_layout', ['preheader' => "We received your " . strtolower($label) . " – reference {$enq['reference']}", 'body' => ob_get_clean()]);
