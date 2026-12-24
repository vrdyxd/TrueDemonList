<?php
declare(strict_types=1);

/**
 * Hosting & Resource Limits Configuration.
 *
 * Set 'infinityfree_mode' => false when moving to a VPS or dedicated server
 * to automatically lift shared-hosting guardrails (pagination caps, low particle
 * counts, video background lock, query-token fallback, batch limits).
 *
 * Any individual key set to a non-null value overrides the mode preset.
 */
return [
    // Master toggle: true = InfinityFree-safe defaults, false = unrestricted VPS defaults
    'infinityfree_mode' => true,

    // Mode presets (resolved automatically by Core\Config::hostingLimit())
    'presets' => [
        'infinityfree' => [
            'ajax_page_size' => 25,
            'max_page_size' => 50,
            'max_execution_guard_seconds' => 18,
            'batch_chunk_size' => 50,
            'enable_file_cache' => true,
            'cache_ttl_seconds' => 120,
            'enable_video_backgrounds' => false,
            'enable_animated_banners' => true,
            'particles_max_count' => 36,
            'inline_points_recalc_limit' => 80,
            'bot_api_allow_query_token' => true,
            'enable_db_translation_overrides' => true,
        ],
        'unrestricted' => [
            'ajax_page_size' => 100,
            'max_page_size' => 250,
            'max_execution_guard_seconds' => 120,
            'batch_chunk_size' => 500,
            'enable_file_cache' => true,
            'cache_ttl_seconds' => 30,
            'enable_video_backgrounds' => true,
            'enable_animated_banners' => true,
            'particles_max_count' => 90,
            'inline_points_recalc_limit' => 10000,
            'bot_api_allow_query_token' => false,
            'enable_db_translation_overrides' => true,
        ],
    ],

    // Explicit per-setting overrides (leave null to follow infinityfree_mode preset)
    'overrides' => [
        'ajax_page_size' => null,
        'max_page_size' => null,
        'max_execution_guard_seconds' => null,
        'batch_chunk_size' => null,
        'enable_file_cache' => null,
        'cache_ttl_seconds' => null,
        'enable_video_backgrounds' => null,
        'enable_animated_banners' => null,
        'particles_max_count' => null,
        'inline_points_recalc_limit' => null,
        'bot_api_allow_query_token' => null,
        'enable_db_translation_overrides' => null,
    ],

    // Avatar strategy: 'external_url' is lightest for shared servers (no uploads, no GD/Imagick)
    // Supports HTTPS avatar URLs, Discord CDN avatars, and automatic SVG initials fallback.
    'avatars' => [
        'mode' => 'external_url', // 'external_url' | 'discord_only'
        'allowed_schemes' => ['https'],
        'max_url_length' => 512,
    ],

    // Optional relay URL if InfinityFree free subdomain anti-bot blocks inbound bot HTTP calls
    'bot_relay' => [
        'enabled' => false,
        'relay_url' => '',
        'cors_origin' => '*',
    ],
];
