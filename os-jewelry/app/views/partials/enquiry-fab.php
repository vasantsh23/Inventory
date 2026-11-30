<?php $count = EnquiryList::count(); ?>
<!-- ============ FLOATING ENQUIRY BUTTON (replaces the cart) ============ -->
<div class="enq-fab<?= $count ? ' has-items' : '' ?>" data-enquiry-fab>
  <div class="enq-fab__panel" id="enqPanel" hidden>
    <div class="enq-fab__head"><strong>Your enquiry list</strong><button type="button" data-enq-panel-close aria-label="Close"><?= icon('close', 16) ?></button></div>
    <ul class="enq-fab__list" data-enquiry-list></ul>
    <a class="btn btn--dark btn--sm" href="<?= e(url('enquiry')) ?>">View enquiry &amp; send <?= icon('arrow-right', 14) ?></a>
  </div>
  <button type="button" class="enq-fab__btn" aria-expanded="false" aria-controls="enqPanel" data-enq-panel-toggle>
    <?= icon('enquiry', 20) ?>
    <span>Enquiry</span>
    <span class="enq-fab__count" data-enquiry-count><?= $count ?></span>
  </button>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
