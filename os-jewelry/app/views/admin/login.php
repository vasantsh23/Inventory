<?php /** Admin login (no layout). Variables: $error, $email */ $siteName = setting('site_name', 'Orion Snow'); ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Log in · <?= e($siteName) ?> admin</title>
<link rel="icon" href="<?= e(url('assets/brand/orion-snow-favicon.ico')) ?>" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="adm adm-login">
<main class="adm-login__box">
  <img src="<?= e(url('assets/brand/orion-snow-logo.png')) ?>" alt="<?= e($siteName) ?>" width="200" height="31">
  <h1>Admin login</h1>
  <?php foreach (Admin::flashes() as [$type, $msg]): ?><p class="adm-flash adm-flash--<?= e($type) ?>"><?= e($msg) ?></p><?php endforeach; ?>
  <?php if ($error): ?><p class="adm-flash adm-flash--error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="<?= e(url('admin/login')) ?>" class="adm-form">
    <?= Admin::field() ?>
    <label class="adm-field"><span>E-mail</span><input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus></label>
    <label class="adm-field"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit" class="adm-btn adm-btn--primary adm-btn--block">Log in</button>
  </form>
  <a class="adm-login__back" href="<?= e(url()) ?>">← Back to the website</a>
</main>
</body>
</html>
