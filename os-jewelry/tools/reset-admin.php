<?php
/**
 * Create an admin account or set a new password (command line only – for a lost password or a new server).
 *
 *   php tools/reset-admin.php info@orionsnow.com
 *
 * Asks for the new password (input hidden where the terminal allows). The account is created if it does not exist
 * and activated if it was deactivated. Failed-login blocks for this e-mail are cleared.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require __DIR__ . '/../app/bootstrap.php';

$email = mb_strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/reset-admin.php <e-mail>\n");
    exit(1);
}

$ask = function (string $prompt): string {
    echo $prompt;
    $hide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec') && trim((string)shell_exec('tty 2>/dev/null')) !== '';
    if ($hide) {
        shell_exec('stty -echo');
    }
    $v = rtrim((string)fgets(STDIN), "\r\n");
    if ($hide) {
        shell_exec('stty echo');
        echo PHP_EOL;
    }
    return $v;
};

$pw = $ask('New password (at least 10 characters): ');
if (mb_strlen($pw) < 10) {
    fwrite(STDERR, "The password must have at least 10 characters.\n");
    exit(1);
}
if ($ask('Repeat the password: ') !== $pw) {
    fwrite(STDERR, "The passwords are not the same.\n");
    exit(1);
}

$hash = password_hash($pw, PASSWORD_DEFAULT);
if (Database::value('SELECT 1 FROM admin_users WHERE email = ?', [$email])) {
    Database::run('UPDATE admin_users SET password_hash = ?, is_active = 1 WHERE email = ?', [$hash, $email]);
    echo "Password changed for $email.\n";
} else {
    Database::insert('admin_users', ['email' => $email, 'name' => '', 'password_hash' => $hash, 'is_active' => 1, 'created_at' => now()]);
    echo "Admin account created: $email.\n";
}
Database::run('DELETE FROM login_attempts WHERE email = ?', [$email]);
