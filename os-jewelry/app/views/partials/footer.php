<?php
/**
 * Minimal footer – kept simple so the catalogue module can be placed inside another site design.
 */
$siteName = setting('site_name', 'Orion Snow');
?>
<!-- ============ FOOTER ============ -->
<footer class="footer footer--simple">
  <div class="container footer__simple">
    <span>© <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
  </div>
</footer>

<!-- ============ FLOATING CONTACT ============ -->
<div class="float-contact">
  <a href="mailto:<?= e(setting('contact_email', 'info@orionsnow.com')) ?>" aria-label="Email"><?= icon('mail', 15) ?></a>
  <?php if (setting('contact_phone')): ?><a href="tel:<?= e(str_replace(' ', '', setting('contact_phone'))) ?>" aria-label="Phone"><?= icon('phone', 15) ?></a><?php endif; ?>
</div>
