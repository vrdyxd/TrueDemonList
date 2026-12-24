-- Migration 004: Platform Features (Notifications, Shared User Themes, Translations, Bot API Tokens)

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(48) NOT NULL DEFAULT 'system',
    title VARCHAR(160) NOT NULL,
    body TEXT NULL,
    link_url VARCHAR(255) NULL,
    payload_json TEXT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at TIMESTAMP NULL DEFAULT NULL,
    discord_dm_sent TINYINT(1) NOT NULL DEFAULT 0,
    discord_dm_error VARCHAR(255) NULL,
    discord_dm_sent_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notifications_user_unread (user_id, is_read, created_at),
    KEY idx_notifications_type (type),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_themes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(40) NOT NULL,
    name VARCHAR(80) NOT NULL,
    author_user_id INT UNSIGNED NULL,
    base_preset VARCHAR(24) NOT NULL DEFAULT 'dark',
    accent_color CHAR(7) NOT NULL,
    bg_color CHAR(7) NOT NULL,
    card_bg_color CHAR(7) NOT NULL,
    text_color CHAR(7) NOT NULL,
    header_bg_color CHAR(7) NOT NULL,
    background_style VARCHAR(32) NOT NULL DEFAULT 'gd-grid',
    extra_vars_json TEXT NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    views_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_themes_slug (slug),
    KEY idx_user_themes_author (author_user_id),
    KEY idx_user_themes_public (is_public, created_at),
    CONSTRAINT fk_user_themes_author
        FOREIGN KEY (author_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS translations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    locale VARCHAR(10) NOT NULL,
    translation_key VARCHAR(120) NOT NULL,
    value TEXT NOT NULL,
    updated_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_translations_locale_key (locale, translation_key),
    KEY idx_translations_locale (locale),
    CONSTRAINT fk_translations_updated_by
        FOREIGN KEY (updated_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    scopes VARCHAR(255) NOT NULL DEFAULT 'read',
    created_by_user_id INT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_used_at TIMESTAMP NULL DEFAULT NULL,
    expires_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_api_tokens_hash (token_hash),
    KEY idx_api_tokens_active (is_active),
    CONSTRAINT fk_api_tokens_created_by
        FOREIGN KEY (created_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
