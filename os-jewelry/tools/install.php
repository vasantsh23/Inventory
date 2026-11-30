<?php
/**
 * Install / update the website database (run from the command line).
 *
 *   php tools/install.php                 create or upgrade the database, import the catalogue + images
 *   php tools/install.php --fresh         delete the database and start over (uploads are kept, images re-linked)
 *   php tools/install.php --no-images     import data only
 *   php tools/install.php --migrate-only  only apply new migrations
 *
 * On first install an admin account is created. Its password is shown once in the terminal (it is not stored
 * in a file); change it after the first login. Lost it? php tools/reset-admin.php <e-mail>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
require __DIR__ . '/../app/bootstrap.php';

$args = array_slice($argv, 1);
$fresh = in_array('--fresh', $args, true);
$noImages = in_array('--no-images', $args, true);
$migrateOnly = in_array('--migrate-only', $args, true);
$say = function (string $msg) { echo $msg, PHP_EOL; };
$t0 = microtime(true);

if ($fresh) {
    foreach (['', '-wal', '-shm'] as $suffix) {
        $f = config('db.path') . $suffix;
        if (is_file($f)) {
            unlink($f);
        }
    }
    $say('Database deleted (fresh install).');
}

$applied = Migrator::migrate();
$say($applied ? 'Migrations applied: ' . implode(', ', $applied) : 'Database schema is up to date.');
if ($tones = ImageProcessor::fillMissingTones()) {
    $say("Metal tone detected for $tones images.");
}
if ($migrateOnly) {
    exit(0);
}

// catalogue import
$xlsx = realpath(config('paths.catalogue_xlsx')) ?: config('paths.catalogue_xlsx');
$images = realpath(config('paths.catalogue_images')) ?: config('paths.catalogue_images');
if (!is_file($xlsx)) {
    $say("Catalogue spreadsheet not found: $xlsx");
    exit(1);
}
$say("Importing catalogue from $xlsx");
$importer = new CatalogueImporter($say);
$stats = $importer->run($xlsx, $images, !$noImages && is_dir($images));
if ($stats['missing_images']) {
    $say('Products without images: ' . implode(', ', array_slice($stats['missing_images'], 0, 20))
        . (count($stats['missing_images']) > 20 ? ' …' : ''));
}

// first admin account
if (!Database::value('SELECT COUNT(*) FROM admin_users')) {
    $password = bin2hex(random_bytes(8));
    Database::insert('admin_users', [
        'email' => config('mail.enquiry_to'), 'name' => 'Administrator',
        'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'is_active' => 1, 'created_at' => now(),
    ]);
    setting_save('initial_admin_password_pending', '1');     // the admin shows a reminder until it is changed
    $say('Admin account created: ' . config('mail.enquiry_to'));
    $say("Password (shown only now – write it down and change it after the first login): $password");
}

$say(sprintf('Done in %.1f s.', microtime(true) - $t0));
