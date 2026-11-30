<?php
/** Admin: login / logout, dashboard, own account, settings, admin users. */
final class AdminController
{
    // ------------------------------------------------------------------ login

    public function login(array $p): void
    {
        if (!empty($_SESSION['admin_id']) && time() - (int)($_SESSION['admin_last'] ?? 0) < Admin::TIMEOUT) {
            redirect('admin');
        }
        $error = null;
        $email = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = trim((string)($_POST['email'] ?? ''));
            $sent = (string)($_POST['_csrf'] ?? '');
            if ($sent === '' || !hash_equals(Admin::csrf(), $sent)) {
                $error = 'The form expired. Please try again.';
            } else {
                $error = Admin::attempt($email, (string)($_POST['password'] ?? ''));
                if ($error === null) {
                    $to = (string)($_SESSION['admin_after_login'] ?? 'admin');
                    unset($_SESSION['admin_after_login']);
                    redirect(strpos($to, 'admin') === 0 ? $to : 'admin', 303);
                }
            }
        }
        header('X-Robots-Tag: noindex, nofollow');
        View::render('admin/login', ['error' => $error, 'email' => $email], null);
    }

    public function logout(array $p): void
    {
        Admin::checkCsrf();
        Admin::logout();
        Admin::flash('success', 'You are logged out.');
        redirect('admin/login', 303);
    }

    // ------------------------------------------------------------------ dashboard

    public function dashboard(array $p): void
    {
        Admin::user();
        $count = fn($sql, $params = []) => (int)Database::value($sql, $params);
        $stats = [
            'designs'        => $count('SELECT COUNT(*) FROM designs WHERE EXISTS (SELECT 1 FROM products p WHERE p.design_id = designs.id AND p.deleted_at IS NULL)'),
            'designs_hidden' => $count('SELECT COUNT(*) FROM designs WHERE is_visible = 0'),
            'styles'         => $count('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL'),
            'styles_hidden'  => $count('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_visible = 0'),
            'trash'          => $count('SELECT COUNT(*) FROM products WHERE deleted_at IS NOT NULL'),
            'no_images'      => $count('SELECT COUNT(*) FROM products p WHERE deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM product_images pi WHERE pi.product_id = p.id)'),
            'enq_new'        => $count("SELECT COUNT(*) FROM enquiries WHERE status = 'new'"),
            'enq_week'       => $count('SELECT COUNT(*) FROM enquiries WHERE created_at > ?', [date('Y-m-d H:i:s', time() - 7 * 86400)]),
            'enq_total'      => $count('SELECT COUNT(*) FROM enquiries'),
            'mail_failed'    => $count("SELECT COUNT(*) FROM enquiries WHERE mail_status = 'failed'"),
            'categories'     => $count('SELECT COUNT(*) FROM categories WHERE parent_id IS NOT NULL'),
        ];
        Admin::render('dashboard', [
            'title' => 'Dashboard', 'active' => 'dashboard', 'stats' => $stats,
            'latest' => Database::all('SELECT e.*, (SELECT COUNT(*) FROM enquiry_items i WHERE i.enquiry_id = e.id) AS items FROM enquiries e ORDER BY e.id DESC LIMIT 8'),
            'lastImport' => Database::one('SELECT * FROM import_runs ORDER BY id DESC LIMIT 1'),
            'mailReady' => (config('postmark.token') ?: setting('postmark_token')) && (config('postmark.from') ?: setting('postmark_from')),
        ]);
    }

    // ------------------------------------------------------------------ own account

    public function account(array $p): void
    {
        $u = Admin::user();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            Admin::checkCsrf();
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100);
            Database::run('UPDATE admin_users SET name = ? WHERE id = ?', [$name, $u['id']]);
            $new = (string)($_POST['new_password'] ?? '');
            if ($new !== '') {
                $hash = (string)Database::value('SELECT password_hash FROM admin_users WHERE id = ?', [$u['id']]);
                if (!password_verify((string)($_POST['current_password'] ?? ''), $hash)) {
                    Admin::flash('error', 'Your current password is not correct – the password was not changed.');
                    redirect('admin/account', 303);
                }
                if ($err = self::passwordProblem($new, (string)($_POST['new_password2'] ?? ''))) {
                    Admin::flash('error', $err);
                    redirect('admin/account', 303);
                }
                Database::run('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
                setting_save('initial_admin_password_pending', '0');   // the first password is no longer in use
                Admin::flash('success', 'Your password has been changed.');
            } else {
                Admin::flash('success', 'Your details are saved.');
            }
            redirect('admin/account', 303);
        }
        Admin::render('account', ['title' => 'My account', 'active' => 'account', 'me' => $u]);
    }

    public static function passwordProblem(string $pw, string $repeat): ?string
    {
        if (mb_strlen($pw) < 10) {
            return 'The password must have at least 10 characters.';
        }
        if ($pw !== $repeat) {
            return 'The two passwords are not the same.';
        }
        return null;
    }

    // ------------------------------------------------------------------ settings

    /** key => [label, type, group, help] */
    public const SETTINGS = [
        'site_name'             => ['Site name', 'text', 'shop', ''],
        'contact_email'         => ['Contact e-mail', 'email', 'shop', 'Shown in e-mails and the floating contact button.'],
        'contact_phone'         => ['Contact phone', 'text', 'shop', 'Optional.'],
        'enquiry_to'            => ['Send enquiries to', 'email', 'mail', 'Every enquiry is e-mailed to this address.'],
        'enquiry_customer_copy' => ['Send a confirmation copy to the customer', 'bool', 'mail', ''],
        'postmark_from'         => ['Postmark sender (From)', 'email', 'mail', 'Must be a verified sender signature or domain in Postmark.'],
        'postmark_token'        => ['Postmark Server API token', 'secret', 'mail', 'Leave empty to keep the current token.'],
        'delivery_text_1'       => ['Product page – line 1 (truck icon)', 'text', 'texts', ''],
        'delivery_text_2'       => ['Product page – line 2 (check icon)', 'text', 'texts', ''],
        'delivery_text_3'       => ['Product page – line 3 (box icon)', 'text', 'texts', ''],
    ];

    public function settings(array $p): void
    {
        Admin::user();
        Admin::render('settings', [
            'title' => 'Settings', 'active' => 'settings', 'fields' => self::SETTINGS,
            'tokenFromConfig' => (bool)config('postmark.token'),
            'fromFromConfig' => (bool)config('postmark.from'),
            'rates' => ['count' => count(ExchangeRate::rates()) - 1, 'date' => setting('fx_rates_date'), 'updated' => setting('fx_rates_updated')],
        ]);
    }

    public function saveSettings(array $p): void
    {
        Admin::post();
        $errors = [];
        foreach (self::SETTINGS as $key => [$label, $type]) {
            $v = $_POST[$key] ?? null;
            if ($type === 'bool') {
                setting_save($key, empty($v) ? '0' : '1');
                continue;
            }
            $v = trim((string)$v);
            if ($type === 'secret') {
                if ($v !== '') {
                    setting_save($key, $v);
                } elseif (!empty($_POST[$key . '_clear'])) {
                    setting_save($key, '');
                }
                continue;
            }
            if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "$label: not a valid e-mail address.";
                continue;
            }
            if ($type === 'number') {
                $v = str_replace(',', '.', $v);
                if (!is_numeric($v) || (float)$v < 0) {
                    $errors[] = "$label: enter a number of 0 or more.";
                    continue;
                }
            }
            if ($type === 'price_display' && !in_array($v, ['from', 'full', 'hidden'], true)) {
                $v = 'from';
            }
            if ($type === 'markup_type' && !in_array($v, ['percent', 'fixed'], true)) {
                $v = 'percent';
            }
            if ($key === 'enquiry_to' && $v === '') {
                $errors[] = "$label is required.";
                continue;
            }
            setting_save($key, mb_substr($v, 0, 500));
        }
        $errors ? Admin::flash('error', implode(' ', $errors)) : Admin::flash('success', 'Settings saved.');
        redirect('admin/settings', 303);
    }

    public function updateRates(array $p): void
    {
        Admin::post();
        $r = ExchangeRate::refresh();
        $r['ok'] ? Admin::flash('success', "Exchange rates updated: {$r['count']} currencies, rate date {$r['date']}.")
                 : Admin::flash('error', 'Exchange rates could not be updated: ' . $r['error']);
        redirect('admin/settings', 303);
    }

    public function testMail(array $p): void
    {
        $u = Admin::post();
        $to = (string)setting('enquiry_to', config('mail.enquiry_to'));
        $r = Mailer::send($to, 'Test e-mail from the ' . setting('site_name', 'Orion Snow') . ' website',
            View::capture('emails/_layout', ['preheader' => 'Test e-mail', 'body' => '<p>This is a test e-mail sent from Admin → Settings by ' . e($u['email']) . '. If you can read it, sending works.</p>']),
            "This is a test e-mail sent from Admin → Settings. If you can read it, sending works.\n", null, null, 'test');
        if ($r['status'] === 'sent') {
            Admin::flash('success', "Test e-mail sent to $to.");
        } elseif ($r['status'] === 'saved') {
            Admin::flash('info', 'Postmark is not configured yet, so the test e-mail was saved in storage/mail/ instead of being sent.');
        } else {
            Admin::flash('error', 'Sending failed: ' . $r['detail']);
        }
        redirect('admin/settings', 303);
    }

    // ------------------------------------------------------------------ users

    public function users(array $p): void
    {
        $me = Admin::user();
        Admin::render('users', ['title' => 'Users', 'active' => 'users', 'me' => $me,
            'users' => Database::all('SELECT id, email, name, is_active, last_login_at, created_at FROM admin_users ORDER BY email')]);
    }

    public function createUser(array $p): void
    {
        Admin::post();
        $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100);
        $pw = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Admin::flash('error', 'Enter a valid e-mail address.');
        } elseif (Database::value('SELECT 1 FROM admin_users WHERE email = ?', [$email])) {
            Admin::flash('error', 'There is already a user with this e-mail address.');
        } elseif ($err = self::passwordProblem($pw, (string)($_POST['password2'] ?? ''))) {
            Admin::flash('error', $err);
        } else {
            Database::insert('admin_users', ['email' => $email, 'name' => $name, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
                'is_active' => 1, 'created_at' => now()]);
            Admin::flash('success', "User $email added.");
        }
        redirect('admin/users', 303);
    }

    public function updateUser(array $p): void
    {
        $me = Admin::post();
        $id = (int)$p['id'];
        $u = Database::one('SELECT * FROM admin_users WHERE id = ?', [$id]);
        if (!$u) {
            Router::notFound();
        }
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'toggle') {
            if ($id === (int)$me['id']) {
                Admin::flash('error', 'You cannot deactivate your own account.');
            } elseif ($u['is_active'] && self::activeCount() <= 1) {
                Admin::flash('error', 'At least one active user is needed.');
            } else {
                Database::run('UPDATE admin_users SET is_active = ? WHERE id = ?', [$u['is_active'] ? 0 : 1, $id]);
                Admin::flash('success', $u['email'] . ($u['is_active'] ? ' deactivated.' : ' activated.'));
            }
        } elseif ($action === 'password') {
            $pw = (string)($_POST['password'] ?? '');
            if ($err = self::passwordProblem($pw, (string)($_POST['password2'] ?? ''))) {
                Admin::flash('error', $err);
            } else {
                Database::run('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
                Admin::flash('success', 'New password set for ' . $u['email'] . '.');
            }
        } elseif ($action === 'delete') {
            if ($id === (int)$me['id']) {
                Admin::flash('error', 'You cannot delete your own account.');
            } elseif ($u['is_active'] && self::activeCount() <= 1) {
                Admin::flash('error', 'At least one active user is needed.');
            } else {
                Database::run('DELETE FROM admin_users WHERE id = ?', [$id]);
                Admin::flash('success', $u['email'] . ' deleted.');
            }
        }
        redirect('admin/users', 303);
    }

    private static function activeCount(): int
    {
        return (int)Database::value('SELECT COUNT(*) FROM admin_users WHERE is_active = 1');
    }
}
