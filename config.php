<?php
declare(strict_types=1);

/**
 * Main Application Configuration Loader.
 *
 * Merges white-label list settings (config/list.php), toggleable hosting
 * limits (config/hosting.php), safe defaults, and optional private overrides
 * from config/local.php (gitignored).
 */
$baseConfig = [
    'app' => [
        'base_url' => '',
        'public_url' => '',
        'timezone' => 'Europe/Minsk',
        'debug' => false,
        'session_namespace' => '',
        'migrate_token' => '',
        'version' => '2.0.0',
    ],

    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'true_demonlist',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'legacy_db' => [
        'host' => '',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'list' => require __DIR__ . '/config/list.php',
    'hosting' => require __DIR__ . '/config/hosting.php',

    'discord' => [
        'webhook_url' => '',
        'bot_token' => '',
        'bot_api_base_url' => 'https://discord.com/api/v10',
        'server_widget_url' => '',
        'server_id' => '',
    ],

    'telegram' => [
        'bot_token' => '',
    ],

    'api' => [
        'bot_secret' => '',
    ],

    'security' => [
        'csrf_token_key' => '_csrf_token',
        'session_lifetime' => 60 * 60 * 24 * 90, // 90 days
        'login_max_attempts' => 5,
        'login_lockout_seconds' => 900,
    ],
];

$localConfigPath = __DIR__ . '/config/local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $baseConfig = array_replace_recursive($baseConfig, $localConfig);
    }
}

return $baseConfig;
