<?php
/**
 * templates/search/_parts/inquiry_modal.php — the Inquiry form, opened by
 * any button with id="inquiryBtn" (Results: the ticked stones) or
 * data-inquiry-ids="<maindata id>" (Diamond Details: that stone).
 * Posts to modules/user/inquiry_submit.php (assets/js/inquiry.js),
 * which creates the consignment order CO/YY-SRNO and e-mails it.
 * Name, e-mail and Invoice to are pre-filled from the user's account.
 */
if (!function_exists('csrf_token')) { http_response_code(404); exit; } // only from a page
if (!function_exists('co_user_defaults')) {
    require_once __DIR__ . '/../../../includes/consignment_order.php';
}
$coDef = co_user_defaults();
?>
<link rel="stylesheet" href="<?= e(asset_url_versioned('/assets/css/inquiry.css')) ?>">
<div class="inq-overlay" id="inquiryModal" hidden role="dialog" aria-modal="true" aria-labelledby="inqTitle">
    <form class="inq-box" id="inquiryForm" method="post" action="<?= e(asset_url('/modules/user/inquiry_submit.php')) ?>" novalidate>
        <div class="inq-head">
            <div>
                <h2 id="inqTitle">Inquiry</h2>
                <p class="inq-sub" id="inqStones"></p>
            </div>
            <button type="button" class="inq-close" data-inq-close aria-label="Close">&times;</button>
        </div>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="ids" id="inqIds" value="">

        <div class="inq-grid">
            <label class="inq-field"><span>Name <span class="inq-req">*</span></span>
                <input type="text" name="name" maxlength="150" required autocomplete="name" value="<?= e($coDef['name']) ?>">
            </label>
            <label class="inq-field"><span>E-mail <span class="inq-req">*</span></span>
                <input type="email" name="email" maxlength="190" required autocomplete="email" value="<?= e($coDef['email']) ?>">
            </label>

            <fieldset class="inq-field inq-addr">
                <legend>Invoice to <span class="inq-req">*</span></legend>
                <?php for ($i = 1; $i <= 4; $i++): ?>
                    <input type="text" name="invoice_to_<?= $i ?>" maxlength="150" aria-label="Invoice to line <?= $i ?>" value="<?= e($coDef['invoice'][$i - 1]) ?>" placeholder="Line <?= $i ?>">
                <?php endfor; ?>
            </fieldset>
            <fieldset class="inq-field inq-addr">
                <legend>Ship to <button type="button" class="inq-link" id="inqSameAddr">same as invoice</button></legend>
                <?php for ($i = 1; $i <= 4; $i++): ?>
                    <input type="text" name="ship_to_<?= $i ?>" maxlength="150" aria-label="Ship to line <?= $i ?>" value="<?= e($coDef['invoice'][$i - 1]) ?>" placeholder="Line <?= $i ?>">
                <?php endfor; ?>
            </fieldset>

            <label class="inq-field">Requested delivery date
                <input type="date" name="delivery_date" min="<?= e(date('Y-m-d')) ?>">
            </label>
            <label class="inq-field">Payment terms
                <input type="text" name="payment_terms" maxlength="100" placeholder="e.g. 30 days">
            </label>
            <label class="inq-field inq-wide">Notes
                <textarea name="notes" rows="3" maxlength="2000"></textarea>
            </label>
        </div>

        <p class="inq-msg" id="inqMsg" role="alert" hidden></p>
        <div class="inq-actions">
            <button type="button" class="inq-btn inq-btn--plain" data-inq-close>Cancel</button>
            <button type="submit" class="inq-btn inq-btn--go" id="inqSubmit">Send inquiry</button>
        </div>
    </form>
</div>
<script src="<?= e(asset_url_versioned('/assets/js/inquiry.js')) ?>"></script>
