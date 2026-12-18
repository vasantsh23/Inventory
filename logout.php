<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (csrf_verify($_POST['csrf_token'] ?? null)) {
        // Always a full log-out: the session ends and this device's sign-in
        // is forgotten. A login ID remembered with "Remember me" stays, so
        // the login screen is filled in next time.
        logout(true);
    }
    header('Location: ' . asset_url('/index.php'));
    exit;
}

if (!is_logged_in()) {
    header('Location: ' . asset_url('/index.php'));
    exit;
}

$username = current_user()['username'];

require_once __DIR__ . '/includes/header.php';
?>
    <section class="login-section">
        <h1>Log out</h1>
        <p>Sign out of <strong><?= e($username) ?></strong>'s account on this device.</p>

        <form method="post" action="<?= e(asset_url('/logout.php')) ?>" style="margin-top:20px;">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="full">
            <button type="submit" class="btn-primary" style="width:100%;">Log out</button>
            <p class="hint">Ends your session on this device. If you ticked “Remember me” when you signed in, your login ID will already be filled in next time.</p>
        </form>

        <p style="margin-top:22px; text-align:center;">
            <a href="<?= e(asset_url('/index.php')) ?>">Cancel and go back</a>
        </p>
    </section>
<?php
require_once __DIR__ . '/includes/footer.php';
