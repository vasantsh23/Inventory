<?php /** E-mail wrapper. Variables: $preheader, $body */ ?><!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= e(setting('site_name', 'Orion Snow')) ?></title></head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif">
<span style="display:none;max-height:0;overflow:hidden"><?= e($preheader) ?></span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4">
  <tr><td align="center" style="padding:24px 12px">
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:10px">
      <tr><td align="center" style="padding:26px 24px 18px;border-bottom:1px solid #eeeeee">
        <img src="<?= e(absolute_url('assets/brand/orion-snow-logo.png')) ?>" width="200" alt="<?= e(setting('site_name', 'Orion Snow')) ?>" style="display:block">
      </td></tr>
      <tr><td style="padding:26px 28px 10px;font-size:15px;line-height:1.6;color:#333333"><?= $body ?></td></tr>
      <tr><td style="padding:18px 28px 26px;font-size:12px;color:#999999;border-top:1px solid #eeeeee">
        <?= e(setting('site_name', 'Orion Snow')) ?> · <?= e(setting('contact_email', 'info@orionsnow.com')) ?><?= setting('contact_phone') ? ' · ' . e(setting('contact_phone')) : '' ?>
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
