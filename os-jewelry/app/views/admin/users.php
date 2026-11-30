<?php /** Variables: $users, $me */ ?>
<div class="adm-grid adm-grid--2">
  <section class="adm-card">
    <div class="adm-card__head"><h2>Admin users</h2></div>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead><tr><th>User</th><th>Status</th><th>Last login</th><th class="adm-col-actions">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): $self = (int)$u['id'] === (int)$me['id']; ?>
            <tr class="<?= $u['is_active'] ? '' : 'is-hidden' ?>">
              <td><b><?= e($u['name'] ?: '—') ?></b><?= $self ? ' <span class="adm-badge adm-badge--new">you</span>' : '' ?><br><small class="muted"><?= e($u['email']) ?></small></td>
              <td><?= $u['is_active'] ? '<span class="adm-badge adm-badge--ok">Active</span>' : '<span class="adm-badge adm-badge--off">Inactive</span>' ?></td>
              <td class="nowrap"><?= $u['last_login_at'] ? e(date('d/m/Y H:i', strtotime($u['last_login_at']))) : '<span class="muted">never</span>' ?></td>
              <td class="adm-col-actions">
                <?php if (!$self): ?>
                  <details class="adm-inline" style="display:inline-block;text-align:left">
                    <summary class="adm-btn adm-btn--sm">Set password</summary>
                    <form method="post" action="<?= e(url('admin/users/' . $u['id'])) ?>" class="adm-form" style="padding:10px 0;min-width:220px">
                      <?= Admin::field() ?><input type="hidden" name="action" value="password">
                      <input class="adm-input" type="password" name="password" placeholder="New password (10+ characters)" minlength="10" required autocomplete="new-password">
                      <input class="adm-input" type="password" name="password2" placeholder="Repeat" minlength="10" required autocomplete="new-password">
                      <button class="adm-btn adm-btn--sm adm-btn--primary" type="submit">Save password</button>
                    </form>
                  </details>
                  <form method="post" action="<?= e(url('admin/users/' . $u['id'])) ?>" class="adm-inline"><?= Admin::field() ?><input type="hidden" name="action" value="toggle"><button class="adm-btn adm-btn--sm" type="submit"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button></form>
                  <form method="post" action="<?= e(url('admin/users/' . $u['id'])) ?>" class="adm-inline" data-confirm="Delete <?= e($u['email']) ?>?"><?= Admin::field() ?><input type="hidden" name="action" value="delete"><button class="adm-btn adm-btn--sm adm-btn--danger" type="submit" aria-label="Delete <?= e($u['email']) ?>"><?= icon('trash', 14) ?></button></form>
                <?php else: ?>
                  <a class="adm-btn adm-btn--sm" href="<?= e(url('admin/account')) ?>">My account</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <form class="adm-card" method="post" action="<?= e(url('admin/users')) ?>">
    <?= Admin::field() ?>
    <div class="adm-card__head"><h2>Add a user</h2></div>
    <div class="adm-card__body adm-form">
      <label class="adm-field"><span>E-mail</span><input type="email" name="email" required autocomplete="off"></label>
      <label class="adm-field"><span>Name</span><input type="text" name="name" maxlength="100" autocomplete="off"></label>
      <label class="adm-field"><span>Password</span><input type="password" name="password" minlength="10" required autocomplete="new-password"><small>At least 10 characters. Share it securely; the user can change it under My account.</small></label>
      <label class="adm-field"><span>Repeat password</span><input type="password" name="password2" minlength="10" required autocomplete="new-password"></label>
    </div>
    <div class="adm-card__foot"><button class="adm-btn adm-btn--primary" type="submit"><?= icon('plus', 14) ?> Add user</button></div>
  </form>
</div>
