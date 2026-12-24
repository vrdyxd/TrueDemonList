<?php
declare(strict_types=1);

/**
 * ============================================================================
 *  UNIVERSAL SITE CONFIGURATION — True DemonList (SITE_CONFIG.php)
 * ============================================================================
 *
 *  Edit values HERE — they automatically apply across the ENTIRE website:
 *  navbar, browser tab title & favicon, logos, default theme & font, seasonal
 *  auto-theme, language, scoring, socials, and Telegram / Discord auto-posting!
 *
 *  How to replace logos & browser tab icon (favicon):
 *    1. Put your PNG/SVG/WebP/ICO files into `config/assets/`
 *    2. Update `logo_dark`, `logo_light`, and `favicon` below.
 * ============================================================================
 */
return [
    // ── 1. Site Name & Branding ─────────────────────────────────────────────
    'name' => 'True DemonList',
    'short_name' => 'TDL',
    'slug' => 'truedemonlist',
    'tagline' => 'The trusted ranking of the hardest Geometry Dash demons, maintained by a dedicated community.',

    // Main menu / Home Hero texts (leave empty '' to use language default or Admin Panel -> Platform override).
    // Supports either a single string or per-language array: ['ru' => '...', 'en' => '...']
    'hero_title' => '',
    'hero_subtitle' => '',

    // ── 2. Logos & Browser Tab Icon (Favicon) ───────────────────────────────
    // logo_mode: 'logo' (image only), 'text' (name only), 'both' (image + name)
    'logo_mode' => 'logo',
    'logo_dark' => 'config/assets/true-demonlist-dark.png',  // Logo on dark themes (Dark, Synthwave, Winter, Halloween, Neon 2.2)
    'logo_light' => 'config/assets/true-demonlist-light.png', // Logo on light themes (Light, Cat)
    'favicon' => 'config/assets/logo.png',           // Icon shown in browser tab
    'logo_height' => 30,
    'logo_max_width' => 230,
    'default_banner_url' => '',

    // ── 3. Default Language, Theme, Font, Background & Seasonal Auto-Switch ─
    // locale:        'en' | 'ru'
    // theme:         'dark' | 'light' | 'synthwave' | 'cat' | 'winter' | 'halloween' | 'neon22'
    // font:          'inter' | 'space-grotesk' | 'outfit' | 'rubik' | 'comfortaa' | 'jetbrains-mono' | 'fira-code' | 'system'
    // background:    'gd-grid' | 'particles' | 'gradient-mesh' | 'parallax-stars' | 'snow' | 'video' | 'none'
    // auto_seasonal: true = automatically activates Winter in Dec-Feb & Halloween in Oct 20-Nov 3 (unless user picks own theme)
    'locale' => 'en',
    'theme' => 'dark',
    'auto_seasonal' => false,
    'font' => 'inter',
    'background' => 'gd-grid',
    'video_bg_url' => '',

    // Brand accent colors (applied across buttons, links, highlights)
    'apply_brand_accent' => true,
    'accent' => '#6366f1',
    'accent_hover' => '#818cf8',
    'accent_secondary' => '#22d3ee',
    'badge_bg' => '#465a7a',

    // ── 4. Scoring Parameters ───────────────────────────────────────────────
    'scoring' => [
        'top1_points' => 1000.0,
        'list_percent_max_rank' => 300,              // List % applies to Top-300 (#1-#300)
        'enable_bonus_points' => false,              // Packs are collections without bonus points
    ],

    // ── 5. Default Leader Contact (used in Demo / Empty DB / API fallback) ──
    'contact' => [
        'creator_name' => 'List Owner',
        'creator_role' => 'Leader',
        'telegram_url' => '',
        'telegram_handle' => '@your_handle',
        'discord_handle' => '',
        'discord_url' => '',
        'vk_url' => '',
    ],

    // ── 6. Project Social Links (Navbar SOCIALS dropdown) ───────────────────
    'socials' => [
        'discord' => '',
        'telegram' => '',
        'youtube' => '',
        'twitter' => '',
        'github' => '',
    ],

    // ── 7. Auto-Posting to Telegram Channel & Discord Webhook ───────────────
    // NO separate bot hosting required! PHP sends directly via Telegram Bot API
    // (https://api.telegram.org/bot<TOKEN>/sendPhoto) and Discord Webhook (text-only).
    // Tip: For production secrets, you may also place these in `config/local.php`.
    'autopost' => [
        'enabled' => true,
        'telegram_bot_token' => '',                  // Token from @BotFather (add bot as admin to your channel)
        'telegram_channel_id' => '',                 // e.g. '@truedemonlist' or '-1001234567890'
        'discord_webhook_url' => '',                 // Discord channel Webhook URL (always posts text-only, no photo)
        'image_for_main_extended' => true,           // Attach 3-card site-style PNG in Telegram for Main (#1-#75) & Extended (#76-#150)
        'batch_advanced_unbounded' => true,          // Queue Advanced (#151-#300) & Unbounded (#301+) as daily text digest
    ],
];
