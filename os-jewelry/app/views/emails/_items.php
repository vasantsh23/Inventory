<?php /** Item table for e-mails. Variables: $items */ $showPrice = Pricing::display() !== 'hidden'; ?>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:8px 0 24px">
  <?php foreach ($items as $it): ?>
  <tr>
    <td width="84" style="padding:12px 12px 12px 0;border-bottom:1px solid #eeeeee;vertical-align:top">
      <?php if ($it['image']): ?><img src="<?= e(absolute_url($it['image'])) ?>" width="72" height="72" alt="" style="display:block;border-radius:6px;background:#f6f6f6"><?php endif; ?>
    </td>
    <td style="padding:12px 0;border-bottom:1px solid #eeeeee;vertical-align:top;font-size:14px;line-height:1.5;color:#111111">
      <a href="<?= e(absolute_url($it['url'])) ?>" style="color:#111111;font-weight:600;text-decoration:none"><?= e($it['title']) ?></a><br>
      <span style="color:#666666">Style <?= e($it['style_no']) ?> · <?= e($it['metal']) ?> <?= e($it['karat']) ?> · <?= !empty($it['quality']) ? 'Diamonds ' . e($it['quality']) . ' · ' : '' ?><?= e(ProductPage::ct($it['carats'])) ?> ct<?= $it['x_type'] ? ' · ' . e($it['x_type']) : '' ?></span><br>
      <span style="color:#666666">Quantity: <?= (int)$it['qty'] ?><?= $showPrice ? ' · Indicative price: ' . e(Pricing::money($it['price'], 'EUR')) : '' ?></span>
      <?php if ($it['note']): ?><br><span style="color:#0B4195">Note: <?= e($it['note']) ?></span><?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
