<?php
/**
 * Enquiry page: the selected pieces (change metal / karat / diamond quality / quantity / note, remove) + contact form.
 * Everything is one form, so it also works without JavaScript; store.js saves changes live.
 * Variables: $items, $errors, $old, $notice, $token
 */
$showPrice = Pricing::display() !== 'hidden';
$total = 0;
foreach ($items as $i) {
    $total += $i['price'] * $i['qty'];
}
$err = fn($k) => !empty($errors[$k]) ? '<span class="field__error" id="err-' . $k . '">' . e($errors[$k]) . '</span>' : '';
$inv = fn($k) => !empty($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
<section class="page-head">
  <div class="container">
    <?= View::capture('partials/breadcrumbs', ['crumbs' => [['Enquiry', null]]]) ?>
    <h1>Your Enquiry</h1>
    <p class="page-head__intro">Check your selection, add your details and send it. We reply within one working day with availability, the final price and the delivery time – free and without obligation.</p>
  </div>
</section>

<form class="container enq" method="post" action="<?= e(url('enquiry')) ?>" novalidate data-enquiry-page>
  <input type="hidden" name="_token" value="<?= e($token) ?>">

  <div class="enq__list">
    <div class="enq__head">
      <h2>Selected pieces <span class="enq__count">(<span data-enquiry-count><?= count($items) ?></span>)</span></h2>
      <a href="<?= e(url('jewellery/all')) ?>" class="enq__browse"><?= icon('plus', 14) ?> Add more pieces</a>
    </div>
    <?php if ($notice): ?><p class="enq__notice" role="status"><?= e($notice) ?></p><?php endif; ?>

    <div class="enq__empty" data-enq-empty<?= $items ? ' hidden' : '' ?>>
      <?= icon('enquiry', 34) ?>
      <p>Your enquiry list is empty.</p>
      <p class="muted">Tick “Select for enquiry” on any piece, or simply send us a message with the form.</p>
      <a class="btn btn--dark btn--sm" href="<?= e(url('jewellery/all')) ?>">Browse jewellery</a>
    </div>

    <ul class="enq__items" data-enq-items>
      <?php foreach ($items as $i): $k = $i['key']; $fk = 'items[' . e($k) . ']'; ?>
        <li class="enq-item" data-enq-item="<?= e($k) ?>" data-prices='<?= e(json_encode($i['prices'])) ?>' data-metal="<?= e(ProductPage::METAL_SLUG[$i['metal']] ?? 'yellow') ?>">
          <a class="enq-item__img" href="<?= e(url($i['url'])) ?>">
            <?php if ($i['image']): ?><img src="<?= e(url($i['image'])) ?>" alt="" width="120" height="120" loading="lazy" data-tone="<?= e($i['tone']) ?>"><?php endif; ?>
          </a>
          <div class="enq-item__body">
            <div class="enq-item__top">
              <div>
                <span class="enq-item__meta"><?= e($i['style_no']) ?> · <?= e($i['sub']) ?></span>
                <a class="enq-item__title" href="<?= e(url($i['url'])) ?>"><?= e($i['title']) ?></a>
                <span class="enq-item__spec"><?= e(ProductPage::ct($i['carats'])) ?> ct<?= $i['total'] && $i['total'] != $i['carats'] ? ' · total ' . e(ProductPage::ct($i['total'])) . ' ct' : '' ?><?= $i['x_type'] ? ' · ' . e($i['x_type']) : '' ?></span>
              </div>
              <button type="submit" name="remove" value="<?= e($k) ?>" class="enq-item__remove" formnovalidate data-enq-remove aria-label="Remove <?= e($i['title']) ?>"><?= icon('close', 16) ?></button>
            </div>
            <div class="enq-item__opts">
              <label class="sel">
                <span>Metal</span>
                <select name="<?= $fk ?>[metal]" data-enq-field="metal">
                  <?php foreach ($i['metals'] as $m): ?><option<?= $m === $i['metal'] ? ' selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                </select>
              </label>
              <label class="sel">
                <span>Karat</span>
                <select name="<?= $fk ?>[karat]" data-enq-field="karat">
                  <?php foreach ($i['karats'] as $kt): ?><option<?= $kt === $i['karat'] ? ' selected' : '' ?>><?= e($kt) ?></option><?php endforeach; ?>
                </select>
              </label>
              <?php if (count($i['qualities']) > 1): ?>
              <label class="sel">
                <span>Diamonds</span>
                <select name="<?= $fk ?>[quality]" data-enq-field="quality">
                  <?php foreach ($i['qualities'] as $q): ?><option value="<?= (int)$q['id'] ?>"<?= $q['id'] === $i['quality'] ? ' selected' : '' ?>><?= e($q['name']) ?></option><?php endforeach; ?>
                </select>
              </label>
              <?php endif; ?>
              <label class="sel sel--qty">
                <span>Qty</span>
                <input type="number" name="<?= $fk ?>[qty]" value="<?= (int)$i['qty'] ?>" min="1" max="99" data-enq-field="qty">
              </label>
              <?php if ($showPrice): ?>
                <span class="enq-item__price"><small>Indicative</small><strong data-enq-price><?= e(Pricing::money($i['price'] * $i['qty'])) ?></strong></span>
              <?php endif; ?>
            </div>
            <label class="enq-item__note">
              <span class="sr-only">Note for this piece</span>
              <input type="text" name="<?= $fk ?>[note]" value="<?= e($i['note']) ?>" maxlength="500" placeholder="Note for this piece (ring size, engraving, …)" data-enq-field="note">
            </label>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($items): ?>
    <div class="enq__foot" data-enq-foot>
      <?php if ($showPrice): ?><p class="enq__total">Indicative total <strong data-enq-total><?= e(Pricing::money($total)) ?></strong><small>incl. VAT · the final price follows in our reply</small></p><?php endif; ?>
      <noscript><button type="submit" name="save" value="1" class="btn btn--outline btn--sm" formnovalidate>Save changes</button></noscript>
    </div>
    <?php endif; ?>
  </div>

  <aside class="enq__form" aria-labelledby="enqFormTitle">
    <div class="enq__card">
      <h2 id="enqFormTitle">Your details</h2>
      <?php if (!empty($errors['form'])): ?><p class="form-alert" role="alert"><?= e($errors['form']) ?></p><?php elseif ($errors): ?><p class="form-alert" role="alert">Please check the fields marked below.</p><?php endif; ?>

      <div class="field">
        <label for="f-name">Name <span aria-hidden="true">*</span></label>
        <input id="f-name" type="text" name="name" value="<?= e($old['name'] ?? '') ?>" required maxlength="100" autocomplete="name"<?= $inv('name') ?>>
        <?= $err('name') ?>
      </div>
      <div class="field">
        <label for="f-email">E-mail <span aria-hidden="true">*</span></label>
        <input id="f-email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>" required maxlength="190" autocomplete="email"<?= $inv('email') ?>>
        <?= $err('email') ?>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="f-phone">Phone</label>
          <input id="f-phone" type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" maxlength="40" autocomplete="tel"<?= $inv('phone') ?>>
          <?= $err('phone') ?>
        </div>
        <div class="field">
          <label for="f-country">Country</label>
          <select id="f-country" name="country" autocomplete="country-name">
            <?php foreach (EnquiryService::COUNTRIES as $c): ?><option<?= ($old['country'] ?? '') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <fieldset class="field field--radios">
        <legend>How should we contact you?</legend>
        <?php foreach (['email' => 'E-mail', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp'] as $val => $lab): ?>
          <label class="radio"><input type="radio" name="contact_method" value="<?= $val ?>"<?= ($old['contact_method'] ?? 'email') === $val ? ' checked' : '' ?>> <?= e($lab) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <div class="field">
        <label for="f-message">Message</label>
        <textarea id="f-message" name="message" rows="4" maxlength="3000" placeholder="Wishes, budget, deadline, questions…"<?= $inv('message') ?>><?= e($old['message'] ?? '') ?></textarea>
      </div>
      <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <div class="field">
        <label class="consent"><input type="checkbox" name="consent" value="1"<?= !empty($old['consent']) ? ' checked' : '' ?> required<?= $inv('consent') ?>> I agree that Orion Snow stores my details to answer this enquiry.</label>
        <?= $err('consent') ?>
      </div>
      <button type="submit" class="btn btn--dark enq__send" data-enq-send><?= icon('mail', 16) ?> Send enquiry</button>
      <p class="enq__small">You receive a copy by e-mail. No payment is taken.</p>
    </div>
  </aside>
</form>
