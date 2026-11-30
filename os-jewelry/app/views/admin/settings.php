<?php
/** Prices live under Admin → Pricing. Variables: $fields, $tokenFromConfig, $fromFromConfig, $rates */
$groups = [
    'shop'  => ['Shop & contact', ''],
    'mail'  => ['Enquiries & e-mail (Postmark)', ''],
    'texts' => ['Product page texts', ''],
];
$input = function (string $key, array $def) use ($tokenFromConfig, $fromFromConfig): string {
    [$label, $type, , $help] = $def;
    $v = (string)setting($key, '');
    $h = $help !== '' ? '<small>' . e($help) . '</small>' : '';
    switch ($type) {
        case 'bool':
            return '<label class="adm-check adm-field--full"><input type="checkbox" name="' . $key . '" value="1"' . ($v === '1' ? ' checked' : '') . '> ' . e($label) . '</label>' . ($help ? '<small class="adm-help adm-field--full">' . e($help) . '</small>' : '');
        case 'secret':
            if ($tokenFromConfig) {
                return '<div class="adm-field"><span>' . e($label) . '</span><input type="text" value="Set in storage/config.local.php" disabled></div>';
            }
            return '<label class="adm-field"><span>' . e($label) . '</span><input type="password" name="' . $key . '" autocomplete="off" placeholder="' . ($v !== '' ? '•••••••• (saved)' : 'Not set') . '">' . $h
                . ($v !== '' ? '<label class="adm-check" style="margin-top:4px"><input type="checkbox" name="' . $key . '_clear" value="1"> Remove the saved token</label>' : '') . '</label>';
        case 'number':
            return '<label class="adm-field"><span>' . e($label) . '</span><input type="number" step="any" min="0" name="' . $key . '" value="' . e($v) . '" required>' . $h . '</label>';
        default:
            $disabled = $key === 'postmark_from' && $fromFromConfig;
            return '<label class="adm-field' . ($type === 'text' && strpos($key, 'delivery') === 0 ? ' adm-field--full' : '') . '"><span>' . e($label) . '</span><input type="' . ($type === 'email' ? 'email' : 'text') . '" name="' . $key . '" value="' . e($disabled ? config('postmark.from') : $v) . '"' . ($disabled ? ' disabled' : '') . ' maxlength="500">' . ($disabled ? '<small>Set in storage/config.local.php</small>' : $h) . '</label>';
    }
};
?>
<form method="post" action="<?= e(url('admin/settings')) ?>" class="adm-form" data-dirty-check>
  <?= Admin::field() ?>
  <?php foreach ($groups as $g => [$heading, $intro]): ?>
    <section class="adm-card">
      <div class="adm-card__head"><h2><?= e($heading) ?></h2></div>
      <div class="adm-card__body adm-form">
        <?php if ($intro): ?><p class="muted" style="margin:0"><?= e($intro) ?></p><?php endif; ?>
        <div class="adm-form-grid">
          <?php foreach ($fields as $key => $def): if ($def[2] !== $g) continue; ?><?= $input($key, $def) ?><?php endforeach; ?>
        </div>
      </div>
      <?php if ($g === 'mail'): ?>
        <div class="adm-card__foot" style="justify-content:flex-start">
          <button type="submit" class="adm-btn adm-btn--sm" form="testMailForm"><?= icon('mail', 14) ?> Send a test e-mail</button>
          <span class="muted">Sends to the "Send enquiries to" address (save your changes first).</span>
        </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
  <div><button type="submit" class="adm-btn adm-btn--primary">Save settings</button></div>
</form>
<form id="testMailForm" method="post" action="<?= e(url('admin/settings/test-mail')) ?>"><?= Admin::field() ?></form>

<p class="muted" style="margin:0">Gold price, markups, making cost, VAT and diamond qualities: <a href="<?= e(url('admin/pricing')) ?>">Pricing</a>.</p>

<section class="adm-card">
  <div class="adm-card__head"><h2>Exchange rates</h2>
    <form method="post" action="<?= e(url('admin/settings/rates')) ?>" class="adm-inline"><?= Admin::field() ?><button type="submit" class="adm-btn adm-btn--sm"><?= icon('download', 14) ?> Update now</button></form>
  </div>
  <div class="adm-card__body">
    <p class="adm-kv" style="margin:0">
      <span>Currencies <b><?= (int)$rates['count'] ?></b></span>
      <span>Rate date <b><?= $rates['date'] ? e(date('d/m/Y', strtotime($rates['date']))) : '—' ?></b></span>
      <span>Last update <b><?= $rates['updated'] ? e(date('d/m/Y H:i', strtotime($rates['updated']))) : '—' ?></b></span>
      <?php foreach (['USD', 'GBP', 'JPY', 'INR'] as $c): if (!empty(ExchangeRate::rates()[$c])): ?><span>1 € = <b><?= e(ExchangeRate::rates()[$c]) ?> <?= $c ?></b></span><?php endif; endforeach; ?>
    </p>
    <p class="muted" style="margin:10px 0 0">Rates update automatically once a day (European Central Bank + ExchangeRate-API). Prices are always calculated in EUR.</p>
  </div>
</section>
