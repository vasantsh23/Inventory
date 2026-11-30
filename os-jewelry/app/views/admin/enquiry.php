<?php /** One enquiry. Variables: $e, $items, $mail */ $showPrice = Pricing::display() !== 'hidden'; $total = 0; ?>
<div class="adm-grid adm-grid--2">
  <div class="adm-form" style="gap:20px">
    <section class="adm-card">
      <div class="adm-card__head"><h2><?= e(AdminEnquiryController::TYPES[$e['type']] ?? 'Enquiry') ?> · <?= count($items) ?> piece<?= count($items) === 1 ? '' : 's' ?></h2><?= AdminEnquiryController::statusBadge($e['status']) ?></div>
      <?php if (!$items): ?>
        <p class="adm-empty">No pieces – a message only.</p>
      <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead><tr><th>Piece</th><th>Metal</th><th>Details</th><th class="num">Qty</th><?php if ($showPrice): ?><th class="num">Indicative</th><?php endif; ?></tr></thead>
          <tbody>
            <?php foreach ($items as $i): $o = json_decode((string)$i['options_json'], true) ?: []; $line = (float)($o['price'] ?? 0) * (int)$i['quantity']; $total += $line; ?>
              <tr>
                <td>
                  <div class="adm-title-cell">
                    <?php if ($i['image_path']): ?><img class="adm-thumb adm-thumb--lg" src="<?= e(url($i['image_path'])) ?>" alt="" width="64" height="64" loading="lazy"><?php endif; ?>
                    <div>
                      <?php if ($i['product_id'] && !$i['deleted_at']): ?><a href="<?= e(url('admin/styles/' . $i['product_id'])) ?>"><?= e($i['title']) ?></a><?php else: ?><b><?= e($i['title']) ?></b><?php endif; ?>
                      <small class="mono"><?= e($i['style_no']) ?><?= !empty($o['url']) ? ' · <a href="' . e(url($o['url'])) . '" target="_blank" rel="noopener">view</a>' : '' ?></small>
                    </div>
                  </div>
                  <?php if ($i['note']): ?><div class="adm-note" style="margin-top:8px">Note: <?= e($i['note']) ?></div><?php endif; ?>
                </td>
                <td class="nowrap"><?= e($i['metal_colour']) ?> <?= e($i['karat']) ?><?= !empty($i['quality']) ? '<br><small>Diamonds ' . e($i['quality']) . '</small>' : '' ?></td>
                <td><small><?= e(ProductPage::ct((float)($o['carats'] ?? 0))) ?> ct<?= !empty($o['total_carat']) ? ' · total ' . e(ProductPage::ct((float)$o['total_carat'])) . ' ct' : '' ?><?= !empty($o['x_type']) ? '<br>' . e($o['x_type']) : '' ?><?= !empty($o['setting']) ? '<br>' . e($o['setting']) : '' ?></small></td>
                <td class="num"><?= (int)$i['quantity'] ?></td>
                <?php if ($showPrice): ?><td class="num nowrap"><?= e(Pricing::money($line, 'EUR')) ?></td><?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($showPrice): ?><div class="adm-card__foot"><span class="muted">Indicative total at the time of the enquiry (incl. VAT)</span><b><?= e(Pricing::money($total, 'EUR')) ?></b></div><?php endif; ?>
      <?php endif; ?>
    </section>

    <?php if ($e['message']): ?>
    <section class="adm-card">
      <div class="adm-card__head"><h2>Message</h2></div>
      <div class="adm-card__body"><div class="adm-note"><?= e($e['message']) ?></div></div>
    </section>
    <?php endif; ?>

    <form class="adm-card" method="post" action="<?= e(url('admin/enquiries/' . $e['id'])) ?>">
      <?= Admin::field() ?>
      <div class="adm-card__head"><h2>Follow-up</h2></div>
      <div class="adm-card__body adm-form">
        <label class="adm-field" style="max-width:260px"><span>Status</span>
          <select name="status"><?php foreach (AdminEnquiryController::STATUSES as $k => $l): ?><option value="<?= $k ?>"<?= $e['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        </label>
        <label class="adm-field"><span>Internal notes</span><textarea name="admin_notes" rows="4" placeholder="Only visible in the admin"><?= e($e['admin_notes']) ?></textarea></label>
      </div>
      <div class="adm-card__foot"><button class="adm-btn adm-btn--primary" type="submit">Save</button></div>
    </form>
  </div>

  <div class="adm-form" style="gap:20px">
    <section class="adm-card">
      <div class="adm-card__head"><h2>Customer</h2></div>
      <div class="adm-card__body">
        <dl class="adm-dl">
          <dt>Name</dt><dd><?= e($e['name']) ?></dd>
          <dt>E-mail</dt><dd><a href="mailto:<?= e($e['email']) ?>"><?= e($e['email']) ?></a></dd>
          <dt>Phone</dt><dd><?= $e['phone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $e['phone'])) . '">' . e($e['phone']) . '</a>' : '—' ?></dd>
          <?php if ($e['phone'] && $e['contact_method'] === 'whatsapp'): ?><dt>WhatsApp</dt><dd><a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $e['phone'])) ?>" target="_blank" rel="noopener">Open chat</a></dd><?php endif; ?>
          <dt>Country</dt><dd><?= e($e['country'] ?: '—') ?></dd>
          <dt>Contact by</dt><dd><?= e(EnquiryService::CONTACT_METHODS[$e['contact_method']] ?? $e['contact_method']) ?></dd>
          <?php if ($e['preferred_date']): ?><dt>Preferred date</dt><dd><?= e(date('l d/m/Y', strtotime($e['preferred_date']))) ?></dd><?php endif; ?>
          <dt>Received</dt><dd><?= e(date('d/m/Y H:i', strtotime($e['created_at']))) ?></dd>
        </dl>
      </div>
    </section>

    <section class="adm-card">
      <div class="adm-card__head"><h2>E-mail</h2>
        <form method="post" action="<?= e(url('admin/enquiries/' . $e['id'] . '/resend')) ?>" class="adm-inline"><?= Admin::field() ?><button class="adm-btn adm-btn--sm" type="submit"><?= icon('mail', 13) ?> Re-send to shop</button></form>
      </div>
      <?php if ($e['mail_error']): ?><div class="adm-card__body"><p class="adm-flash adm-flash--error" style="margin:0"><?= e($e['mail_error']) ?></p></div><?php endif; ?>
      <ul class="adm-list">
        <?php foreach ($mail as $m): ?>
          <li><span><?= e($m['to_addr']) ?><br><small class="muted"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></small></span>
            <?= ['sent' => '<span class="adm-badge adm-badge--ok">Sent</span>', 'failed' => '<span class="adm-badge adm-badge--danger" title="' . e($m['response']) . '">Failed</span>', 'saved' => '<span class="adm-badge adm-badge--warn" title="' . e($m['response']) . '">Saved only</span>'][$m['status']] ?? e($m['status']) ?></li>
        <?php endforeach; ?>
        <?php if (!$mail): ?><li class="muted">No e-mails logged.</li><?php endif; ?>
      </ul>
    </section>

    <section class="adm-card">
      <div class="adm-card__body adm-kv" style="justify-content:space-between;align-items:center">
        <span>IP <b class="mono"><?= e($e['ip'] ?: '—') ?></b></span>
        <form method="post" action="<?= e(url('admin/enquiries/' . $e['id'] . '/delete')) ?>" data-confirm="Delete enquiry <?= e($e['reference']) ?> permanently?"><?= Admin::field() ?><button class="adm-btn adm-btn--sm adm-btn--danger" type="submit"><?= icon('trash', 13) ?> Delete enquiry</button></form>
      </div>
    </section>
  </div>
</div>
