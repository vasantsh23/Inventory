<?php /** Variables: $me */ ?>
<form class="adm-card" method="post" action="<?= e(url('admin/account')) ?>" style="max-width:640px">
  <?= Admin::field() ?>
  <div class="adm-card__head"><h2>My account</h2><span class="muted"><?= e($me['email']) ?></span></div>
  <div class="adm-card__body adm-form">
    <label class="adm-field"><span>Name</span><input type="text" name="name" value="<?= e($me['name']) ?>" maxlength="100" autocomplete="name"></label>
    <p class="adm-section-title">Change password</p>
    <label class="adm-field"><span>Current password</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <div class="adm-form-grid">
      <label class="adm-field"><span>New password</span><input type="password" name="new_password" minlength="10" autocomplete="new-password"><small>At least 10 characters.</small></label>
      <label class="adm-field"><span>Repeat new password</span><input type="password" name="new_password2" minlength="10" autocomplete="new-password"></label>
    </div>
    <?php if (setting('initial_admin_password_pending') === '1'): ?>
      <p class="adm-flash adm-flash--warning" style="margin:0">You are still using the first password created at installation. Please choose your own password.</p>
    <?php endif; ?>
  </div>
  <div class="adm-card__foot"><button class="adm-btn adm-btn--primary" type="submit">Save</button></div>
</form>
