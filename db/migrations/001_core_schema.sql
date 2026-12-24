-- Migration 001: Core Schema for Clean Separate Database
-- Compatible with MySQL 5.7/8.0 and MariaDB 10.2+ (InfinityFree & VPS)

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(120) NOT NULL PRIMARY KEY,
    checksum CHAR(64) NOT NULL,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(40) NOT NULL,
    display_name VARCHAR(60) NULL,
    email VARCHAR(120) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('player', 'list_helper', 'list_editor', 'owner') NOT NULL DEFAULT 'player',
    country_code CHAR(2) NULL,
    avatar_url VARCHAR(512) NULL,
    bio TEXT NULL,
    youtube_channel VARCHAR(255) NULL,
    twitch_url VARCHAR(255) NULL,
    twitter_url VARCHAR(255) NULL,
    gd_username VARCHAR(60) NULL,
    socials_json TEXT NULL,
    discord_user_id VARCHAR(32) NULL,
    discord_username VARCHAR(120) NULL,
    discord_avatar_hash VARCHAR(64) NULL,
    discord_dm_enabled TINYINT(1) NOT NULL DEFAULT 1,
    discord_link_pending_user_id VARCHAR(32) NULL,
    discord_link_code_hash VARCHAR(255) NULL,
    discord_link_code_expires_at TIMESTAMP NULL DEFAULT NULL,
    discord_link_requested_at TIMESTAMP NULL DEFAULT NULL,
    active_achievement_id INT UNSIGNED NULL,
    preferred_theme VARCHAR(64) NULL,
    preferred_background VARCHAR(32) NULL,
    preferred_locale VARCHAR(10) NULL,
    points DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    bonus_points DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_banned TINYINT(1) NOT NULL DEFAULT 0,
    comments_disabled TINYINT(1) NOT NULL DEFAULT 0,
    failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    login_locked_until TIMESTAMP NULL DEFAULT NULL,
    legacy_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_discord_user_id (discord_user_id),
    UNIQUE KEY uq_users_legacy_id (legacy_user_id),
    KEY idx_users_role (role),
    KEY idx_users_country (country_code),
    KEY idx_users_points (points),
    KEY idx_users_is_banned (is_banned),
    KEY idx_users_active_achievement (active_achievement_id),
    KEY idx_users_discord_pending (discord_link_pending_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS demons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    position INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    difficulty VARCHAR(50) NOT NULL DEFAULT 'Extreme Demon',
    requirement TINYINT UNSIGNED NOT NULL DEFAULT 100,
    creator VARCHAR(160) NULL,
    creator_more VARCHAR(512) NULL,
    publisher VARCHAR(120) NOT NULL,
    publisher_user_id INT UNSIGNED NULL,
    verifier VARCHAR(120) NULL,
    verifier_user_id INT UNSIGNED NULL,
    video_url VARCHAR(255) NOT NULL,
    thumbnail_url VARCHAR(255) NULL,
    level_id VARCHAR(32) NULL,
    level_password VARCHAR(64) NULL,
    level_length VARCHAR(40) NULL,
    object_count INT UNSIGNED NULL,
    gd_version VARCHAR(16) NULL,
    song VARCHAR(160) NULL,
    description TEXT NULL,
    legacy TINYINT(1) NOT NULL DEFAULT 0,
    comments_disabled TINYINT(1) NOT NULL DEFAULT 1,
    legacy_demon_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_demons_position (position),
    UNIQUE KEY uq_demons_name (name),
    UNIQUE KEY uq_demons_slug (slug),
    UNIQUE KEY uq_demons_legacy_id (legacy_demon_id),
    KEY idx_demons_legacy (legacy),
    KEY idx_demons_level_id (level_id),
    KEY idx_demons_publisher_user (publisher_user_id),
    KEY idx_demons_verifier_user (verifier_user_id),
    CONSTRAINT fk_demons_publisher_user
        FOREIGN KEY (publisher_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_demons_verifier_user
        FOREIGN KEY (verifier_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS completions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demon_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    player_name VARCHAR(120) NOT NULL,
    video_url VARCHAR(255) NOT NULL,
    raw_footage_url VARCHAR(255) NULL,
    progress TINYINT UNSIGNED NOT NULL DEFAULT 100,
    refresh_rate INT UNSIGNED NULL,
    platform VARCHAR(50) NULL,
    placement INT UNSIGNED NULL,
    notes TEXT NULL,
    is_verifier_record TINYINT(1) NOT NULL DEFAULT 0,
    legacy_completion_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_completions_demon_player (demon_id, player_name),
    UNIQUE KEY uq_completions_legacy_id (legacy_completion_id),
    KEY idx_completions_demon_progress (demon_id, progress),
    KEY idx_completions_user (user_id),
    KEY idx_completions_player_name (player_name),
    CONSTRAINT fk_completions_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_completions_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type ENUM('demon', 'completion') NOT NULL DEFAULT 'completion',
    demon_id INT UNSIGNED NULL,
    demon_name VARCHAR(120) NOT NULL,
    difficulty VARCHAR(50) NULL,
    publisher VARCHAR(120) NULL,
    player_name VARCHAR(120) NULL,
    submitted_by_user_id INT UNSIGNED NULL,
    video_url VARCHAR(255) NULL,
    raw_footage_url VARCHAR(255) NULL,
    platform VARCHAR(50) NULL,
    refresh_rate INT UNSIGNED NULL,
    progress TINYINT UNSIGNED NULL,
    notes TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    review_note VARCHAR(255) NULL,
    reviewed_by_user_id INT UNSIGNED NULL,
    legacy_submission_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uq_submissions_legacy_id (legacy_submission_id),
    KEY idx_submissions_status_created (status, created_at),
    KEY idx_submissions_type (type),
    KEY idx_submissions_demon (demon_id),
    KEY idx_submissions_user (submitted_by_user_id),
    CONSTRAINT fk_submissions_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_submissions_user
        FOREIGN KEY (submitted_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_submissions_reviewer
        FOREIGN KEY (reviewed_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS badges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(36) NOT NULL,
    description VARCHAR(140) NULL,
    image_url VARCHAR(255) NULL,
    color CHAR(7) NOT NULL DEFAULT '#465A7A',
    text_color CHAR(7) NOT NULL DEFAULT '#FFFFFF',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_badges_name (name),
    KEY idx_badges_active (is_active),
    CONSTRAINT fk_badges_created_by
        FOREIGN KEY (created_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO badges (name, description, image_url, color, text_color, is_active) VALUES
    ('Verified', 'For players who regularly verify high difficulty levels.', 'assets/badges/badge-20260614115745-f51b1e80.png', '#465A7A', '#FFFFFF', 1),
    ('Moderator', 'Monitors records, verifications, and community rules.', 'assets/badges/badge-20260614120005-3098aaf8.png', '#465A7A', '#FFFFFF', 1),
    ('Supporter', 'Supporters of the project.', 'assets/badges/badge-20260614120118-e7d3ebe3.png', '#465A7A', '#FFFFFF', 1),
    ('Developer', 'Platform developer.', 'assets/badges/badge-20260614120332-7697311b.png', '#465A7A', '#FFFFFF', 1),
    ('Owner', 'Project owner.', 'assets/badges/badge-20260614120421-8306852a.png', '#465A7A', '#FFFFFF', 1),
    ('Special', 'Special community recognition.', 'assets/badges/badge-20260614120504-1a1b2f62.png', '#465A7A', '#FFFFFF', 1),
    ('Editor', 'List administrator.', 'assets/badges/badge-20260614121159-ed12789d.png', '#465A7A', '#FFFFFF', 1),
    ('Helper', 'Reviews submitted records.', 'assets/badges/badge-20260614121425-3409c439.png', '#465A7A', '#FFFFFF', 1);

CREATE TABLE IF NOT EXISTS user_badges (
    user_id INT UNSIGNED NOT NULL,
    badge_id INT UNSIGNED NOT NULL,
    assigned_by_user_id INT UNSIGNED NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, badge_id),
    KEY idx_user_badges_badge (badge_id),
    CONSTRAINT fk_user_badges_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_badges_badge
        FOREIGN KEY (badge_id)
        REFERENCES badges (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_badges_assigned_by
        FOREIGN KEY (assigned_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS packs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(96) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    color CHAR(7) NOT NULL DEFAULT '#6366f1',
    bonus_points DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_approved TINYINT(1) NOT NULL DEFAULT 1,
    created_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_packs_slug (slug),
    KEY idx_packs_approved (is_approved),
    CONSTRAINT fk_packs_created_by
        FOREIGN KEY (created_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pack_levels (
    pack_id INT UNSIGNED NOT NULL,
    demon_id INT UNSIGNED NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (pack_id, demon_id),
    KEY idx_pack_levels_demon (demon_id),
    CONSTRAINT fk_pack_levels_pack
        FOREIGN KEY (pack_id)
        REFERENCES packs (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_pack_levels_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_favorites (
    user_id INT UNSIGNED NOT NULL,
    demon_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, demon_id),
    KEY idx_user_favorites_demon (demon_id),
    CONSTRAINT fk_user_favorites_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_favorites_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS demon_level_info_values (
    demon_id INT UNSIGNED NOT NULL,
    row_key VARCHAR(64) NOT NULL,
    row_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (demon_id, row_key),
    CONSTRAINT fk_demon_info_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_settings (
    setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
