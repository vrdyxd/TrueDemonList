<?php
declare(strict_types=1);

define('APP_ROOT', str_replace('\\', '/', __DIR__));

// Zero-dependency PSR-4 autoloader for App\ -> src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$configPath = APP_ROOT . '/config.php';
if (!is_file($configPath)) {
    throw new RuntimeException('Missing config.php in workspace root.');
}

$loadedConfig = require $configPath;
\App\Core\Config::init(is_array($loadedConfig) ? $loadedConfig : [], APP_ROOT);

$timezone = (string) \App\Core\Config::get('app.timezone', 'UTC');
date_default_timezone_set($timezone);

if ((bool) \App\Core\Config::get('app.debug', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

require_once APP_ROOT . '/src/Helpers/helpers.php';

\App\Core\Session::start();
