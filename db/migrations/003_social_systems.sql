-- Migration 003: Social Systems (Clans, Custom Lists, Achievements)

-- Clans: unlimited members and unlimited clans per user
CREATE TABLE IF NOT EXISTS clans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    tag VARCHAR(12) NOT NULL,
    slug VARCHAR(96) NOT NULL,
    description TEXT NULL,
    avatar_url VARCHAR(512) NULL,
    accent_color CHAR(7) NULL,
    owner_user_id INT UNSIGNED NOT NULL,
    join_policy ENUM('open', 'application', 'invite_only') NOT NULL DEFAULT 'application',
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_clans_name (name),
    UNIQUE KEY uq_clans_slug (slug),
    KEY idx_clans_tag (tag),
    KEY idx_clans_owner (owner_user_id),
    CONSTRAINT fk_clans_owner
        FOREIGN KEY (owner_user_id)
        REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clan_members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    clan_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    role ENUM('owner', 'officer', 'member') NOT NULL DEFAULT 'member',
    status ENUM('active', 'pending_application', 'pending_invite') NOT NULL DEFAULT 'active',
    invited_by_user_id INT UNSIGNED NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    joined_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_clan_members_clan_user (clan_id, user_id),
    KEY idx_clan_members_user_status (user_id, status),
    KEY idx_clan_members_clan_status (clan_id, status),
    CONSTRAINT fk_clan_members_clan
        FOREIGN KEY (clan_id)
        REFERENCES clans (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_clan_members_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_clan_members_invited_by
        FOREIGN KEY (invited_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Custom Player Lists (Public / Unlisted; grant 0 points)
CREATE TABLE IF NOT EXISTS custom_lists (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(96) NOT NULL,
    owner_user_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NULL,
    visibility ENUM('public', 'unlisted') NOT NULL DEFAULT 'public',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    views_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_custom_lists_slug (slug),
    KEY idx_custom_lists_owner (owner_user_id),
    KEY idx_custom_lists_visibility (visibility, created_at),
    CONSTRAINT fk_custom_lists_owner
        FOREIGN KEY (owner_user_id)
        REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS custom_list_levels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    custom_list_id INT UNSIGNED NOT NULL,
    demon_id INT UNSIGNED NOT NULL,
    position INT UNSIGNED NOT NULL,
    note VARCHAR(255) NULL,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_custom_list_levels_pair (custom_list_id, demon_id),
    KEY idx_custom_list_levels_order (custom_list_id, position),
    KEY idx_custom_list_levels_demon (demon_id),
    CONSTRAINT fk_custom_list_levels_list
        FOREIGN KEY (custom_list_id)
        REFERENCES custom_lists (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_custom_list_levels_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Manual / Custom Achievements managed by Admins
CREATE TABLE IF NOT EXISTS achievements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(255) NULL,
    image_url VARCHAR(512) NULL,
    color CHAR(7) NOT NULL DEFAULT '#6366f1',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_achievements_slug (slug),
    KEY idx_achievements_active (is_active),
    CONSTRAINT fk_achievements_created_by
        FOREIGN KEY (created_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_achievements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    achievement_id INT UNSIGNED NOT NULL,
    granted_by_user_id INT UNSIGNED NULL,
    grant_note VARCHAR(255) NULL,
    granted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_achievements_pair (user_id, achievement_id),
    KEY idx_user_achievements_achievement (achievement_id),
    CONSTRAINT fk_user_achievements_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_achievements_achievement
        FOREIGN KEY (achievement_id)
        REFERENCES achievements (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_user_achievements_granted_by
        FOREIGN KEY (granted_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Link users.active_achievement_id now that achievements table exists
ALTER TABLE users
    ADD CONSTRAINT fk_users_active_achievement
    FOREIGN KEY (active_achievement_id)
    REFERENCES achievements (id)
    ON DELETE SET NULL;
