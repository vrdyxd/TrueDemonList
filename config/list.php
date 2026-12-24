<?php
declare(strict_types=1);

/**
 * White-Label List Identity & Branding Configuration.
 * Automatically merges user overrides from `SITE_CONFIG.php` in the project root.
 */
$base = [
    'name' => 'True DemonList',
    'short_name' => 'TDL',
    'slug' => 'truedemonlist',
    'tagline' => 'The trusted ranking of the hardest Geometry Dash demons, maintained by a dedicated community.',
    'hero_title' => '',
    'hero_subtitle' => '',

    'branding' => [
        'mode' => 'logo',
        'logo_dark' => 'config/assets/true-demonlist-dark.png',
        'logo_light' => 'config/assets/true-demonlist-light.png',
        'favicon' => 'config/assets/logo.png',
        'logo_height' => 30,
        'logo_max_width' => 230,
        'default_banner_url' => '',
    ],

    'colors' => [
        'apply_brand_accent' => true,
        'accent' => '#6366f1',
        'accent_hover' => '#818cf8',
        'accent_secondary' => '#22d3ee',
        'badge_bg' => '#465a7a',
    ],

    'tiers' => [
        'main_limit' => 75,
        'extended_limit' => 150,
        'advanced_limit' => 300,
        'show_extended' => false,
        'show_legacy' => false,
    ],

    'scoring' => [
        'formula' => 'globaldemonlist',
        'top1_points' => 1000.0,
        'list_percent_max_rank' => 300,
        'list_percent_ratio' => 0.3333,
        'enable_bonus_points' => false,
    ],

    'contact' => [
        'creator_name' => 'List Owner',
        'creator_role' => 'Leader',
        'creator_bio' => 'Founder and lead administrator of True DemonList.',
        'telegram_url' => '',
        'telegram_handle' => '@your_handle',
        'discord_url' => '',
        'discord_handle' => '',
        'vk_url' => '',
    ],

    'defaults' => [
        'locale' => 'en',
        'supported_locales' => ['en', 'ru'],
        'theme' => 'dark',
        'auto_seasonal' => false,
        'font' => 'inter',
        'background' => 'gd-grid',
        'video_bg_url' => '',
    ],

    'autopost' => [
        'enabled' => true,
        'telegram_bot_token' => '',
        'telegram_channel_id' => '',
        'discord_webhook_url' => '',
        'image_for_main_extended' => true,
        'batch_advanced_unbounded' => true,
    ],

    'embed' => [
        'allow_iframe' => false,
        'frame_ancestors' => [],
        'query_param' => 'embed',
    ],

    'features' => [
        'comments_enabled' => false,
        'level_banners_enabled' => true,
        'clans_enabled' => true,
        'custom_lists_enabled' => true,
        'achievements_enabled' => true,
        'community_ratings_enabled' => true,
        'packs_enabled' => true,
        'public_themes_enabled' => true,
        'discord_dm_enabled' => true,
    ],

    'socials' => [
        'discord' => '',
        'youtube' => '',
        'telegram' => '',
        'twitter' => '',
        'github' => '',
    ],
];

$siteConfigFile = dirname(__DIR__) . '/SITE_CONFIG.php';
if (is_file($siteConfigFile)) {
    $site = require $siteConfigFile;
    if (is_array($site)) {
        foreach (['name', 'short_name', 'slug', 'tagline'] as $k) {
            if (isset($site[$k]) && is_string($site[$k]) && $site[$k] !== '') {
                $base[$k] = $site[$k];
            }
        }
        foreach (['hero_title', 'hero_subtitle'] as $hk) {
            if (array_key_exists($hk, $site) && (is_string($site[$hk]) || is_array($site[$hk]))) {
                $base[$hk] = $site[$hk];
            }
        }
        $brandMap = [
            'logo_mode' => 'mode',
            'logo_dark' => 'logo_dark',
            'logo_light' => 'logo_light',
            'favicon' => 'favicon',
            'logo_height' => 'logo_height',
            'logo_max_width' => 'logo_max_width',
            'default_banner_url' => 'default_banner_url',
        ];
        foreach ($brandMap as $src => $dst) {
            if (array_key_exists($src, $site)) {
                $base['branding'][$dst] = $site[$src];
            }
        }
        foreach (['apply_brand_accent', 'accent', 'accent_hover', 'accent_secondary', 'badge_bg'] as $ck) {
            if (array_key_exists($ck, $site)) {
                $base['colors'][$ck] = $site[$ck];
            }
        }
        foreach (['locale', 'theme', 'font', 'background', 'video_bg_url'] as $dk) {
            if (isset($site[$dk]) && is_string($site[$dk])) {
                $base['defaults'][$dk] = $site[$dk];
            }
        }
        if (array_key_exists('auto_seasonal', $site)) {
            $base['defaults']['auto_seasonal'] = (bool) $site['auto_seasonal'];
        }
        if (isset($site['scoring']) && is_array($site['scoring'])) {
            $base['scoring'] = array_merge($base['scoring'], $site['scoring']);
        }
        if (isset($site['contact']) && is_array($site['contact'])) {
            $base['contact'] = array_merge($base['contact'], $site['contact']);
        }
        if (isset($site['socials']) && is_array($site['socials'])) {
            $base['socials'] = array_merge($base['socials'], $site['socials']);
        }
        if (isset($site['autopost']) && is_array($site['autopost'])) {
            $base['autopost'] = array_merge($base['autopost'], $site['autopost']);
        }
    }
}

return $base;
