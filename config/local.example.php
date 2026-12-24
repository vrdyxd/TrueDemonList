<?php
declare(strict_types=1);

/**
 * Copy this file to config/local.php and fill in your environment secrets.
 * config/local.php is ignored by Git and overrides values from config.php.
 */
return [
    'app' => [
        // Set '' if installed in domain root (/), or '/demonlist' for subdirectory installs
        'base_url' => '',
        'public_url' => 'https://your-domain.example',
        'timezone' => 'Europe/Minsk',
        'debug' => false,
        // Automatically create/sign into a Local Owner profile on localhost / 127.0.0.1
        'local_auto_profile' => true,
        // Secret token required to run db/migrate.php via web (?token=...)
        'migrate_token' => 'change-me-to-a-long-random-secret',
    ],

    // Clean separate database for the rewritten platform
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'true_demonlist',
        'username' => 'root',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    // Optional: old database credentials used ONLY by the Phase 5 migration/importer script
    'legacy_db' => [
        'host' => '',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    // Override InfinityFree mode here if deploying on a VPS (set false to remove all limits)
    'hosting' => [
        'infinityfree_mode' => true,
    ],

    // Discord notifications, OAuth2 1-click login & bot linking
    'discord' => [
        'webhook_url' => '',
        'bot_token' => '',
        'bot_api_base_url' => 'https://discord.com/api/v10',
        'client_id' => '',
        'client_secret' => '',
        'redirect_uri' => '', // e.g. https://your-domain.example/auth/discord/callback
        'server_widget_url' => '',
        'server_id' => '',
    ],

    // Telegram bot integration (Phase 5)
    'telegram' => [
        'bot_token' => '',
    ],

    // Shared API key for external Discord/Telegram bot endpoints
    'api' => [
        'bot_secret' => '',
    ],
];
