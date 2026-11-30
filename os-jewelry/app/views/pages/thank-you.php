<?php /** Thank-you page after sending the enquiry. Variables: $last (reference, name, email, count) or null, $featured */ ?>
<section class="thanks">
  <div class="container thanks__inner">
    <span class="thanks__icon"><?= icon('check', 34) ?></span>
    <?= View::capture('partials/breadcrumbs', ['crumbs' => [['Enquiry', 'enquiry'], ['Thank you', null]]]) ?>
    <?php if ($last): ?>
      <h1>Thank you, <?= e($last['name']) ?>!</h1>
      <p class="thanks__lead">Your enquiry<?= $last['count'] ? ' for ' . (int)$last['count'] . ' piece' . ($last['count'] > 1 ? 's' : '') : '' ?> has been sent. We reply within one working day.</p>
      <div class="thanks__ref">
        <span>Your reference</span>
        <strong><?= e($last['reference']) ?></strong>
      </div>
      <p class="muted">A copy has been sent to <strong><?= e($last['email']) ?></strong>. Not in your inbox? Please check your spam folder.</p>
    <?php else: ?>
      <h1>Thank you!</h1>
      <p class="thanks__lead">Your enquiry has been sent. We reply within one working day.</p>
    <?php endif; ?>

    <ol class="steps steps--plain">
      <li><span class="steps__num">1</span><strong>We check</strong><p>Availability, the final price in your metal and karat, and the delivery time.</p></li>
      <li><span class="steps__num">2</span><strong>We reply</strong><p>By e-mail, phone or WhatsApp – as you asked – within one working day.</p></li>
      <li><span class="steps__num">3</span><strong>You decide</strong><p>Happy with the quotation? We make and ship your piece fully insured.</p></li>
    </ol>
    <div class="thanks__cta">
      <a class="btn btn--dark" href="<?= e(url('jewellery/all')) ?>">Continue browsing</a>
      <a class="btn btn--outline" href="<?= e(url()) ?>">Back to home</a>
    </div>
  </div>
</section>

<?php if ($featured): ?>
<section class="container products-row">
  <div class="section-head"><h2>You May Also Like</h2></div>
  <div class="pgrid pgrid--row">
    <?php foreach ($featured as $c): ?><?= View::capture('partials/card', ['c' => $c]) ?><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
