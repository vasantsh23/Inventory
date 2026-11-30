<?php
/** Loaded by index.php and by the CLI tools. */

define('APP_ROOT', dirname(__DIR__));

// configuration: defaults + optional local overrides (secrets) in storage/
$config = require __DIR__ . '/config.php';
$local = APP_ROOT . '/storage/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}
$GLOBALS['__config'] = $config;

date_default_timezone_set($config['app']['timezone']);

// errors: visible locally, logged in production
error_reporting(E_ALL);
ini_set('display_errors', $config['app']['env'] === 'local' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-errors.log');

require __DIR__ . '/core/helpers.php';
require APP_ROOT . '/includes/icons.php';   // shared inline SVG icons (also used by demo.php)

// simple class loader: app/core, app/controllers, app/models, app/import, app/services
spl_autoload_register(function (string $class) {
    foreach (['core', 'controllers', 'models', 'import', 'services'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
