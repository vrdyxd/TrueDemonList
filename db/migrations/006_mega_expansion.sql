-- Migration 006: Mega Platform Expansion
-- Exact 43 GD Tags, Upcoming Demons, Roulette Leaderboard, Level Comments,
-- Audit Logs, Password Resets, Theme Likes, Subdivisions, Showcase,
-- Clan Banners/Announcements, Telegram Linking, Notification Prefs, Submission Claiming

-- 1. Sync exact 43 tags cleanly (for existing databases upgrading from 002..005)
DELETE FROM tags WHERE slug = 'swing';

INSERT INTO tags (category, slug, name, color, sort_order, is_active) VALUES
    ('version', 'v1-5', '1.5', '#f472b6', 10, 1),
    ('version', 'v1-6', '1.6', '#e879f9', 20, 1),
    ('version', 'v1-6ps', '1.6PS', '#d946ef', 25, 1),
    ('version', 'v1-7', '1.7', '#d8b4fe', 30, 1),
    ('version', 'v1-8', '1.8', '#c084fc', 40, 1),
    ('version', 'v1-9', '1.9', '#a78bfa', 50, 1),
    ('version', 'v1-9ps', '1.9PS', '#9333ea', 55, 1),
    ('version', 'v2-0', '2.0', '#818cf8', 60, 1),
    ('version', 'v2-1', '2.1', '#60a5fa', 70, 1),
    ('version', 'v2-2', '2.2', '#38bdf8', 80, 1),
    ('length', 'medium', 'Medium', '#34d399', 10, 1),
    ('length', 'long', 'Long', '#10b981', 20, 1),
    ('length', 'xl', 'XL', '#f59e0b', 30, 1),
    ('length', 'xxl', 'XXL', '#ef4444', 40, 1),
    ('length', 'xxl-plus', 'XXL+', '#dc2626', 50, 1),
    ('mode', 'ball', 'Ball', '#f87171', 10, 1),
    ('mode', 'cube', 'Cube', '#4ade80', 20, 1),
    ('mode', 'new-swing', 'New Swing', '#fb923c', 30, 1),
    ('mode', 'old-swing', 'Old Swing', '#f97316', 35, 1),
    ('mode', 'overall', 'Overall', '#6366f1', 40, 1),
    ('mode', 'robot', 'Robot', '#94a3b8', 50, 1),
    ('mode', 'ship', 'Ship', '#ec4899', 60, 1),
    ('mode', 'spider', 'Spider', '#c084fc', 70, 1),
    ('mode', 'ufo', 'UFO', '#facc15', 80, 1),
    ('mode', 'wave', 'Wave', '#06b6d4', 90, 1),
    ('gameplay', 'bossfight', 'Bossfight', '#f43f5e', 10, 1),
    ('gameplay', 'chokepoints', 'Chokepoints', '#ef4444', 20, 1),
    ('gameplay', 'clicksync', 'Clicksync', '#22d3ee', 30, 1),
    ('gameplay', 'duals', 'Duals', '#38bdf8', 40, 1),
    ('gameplay', 'fast-paced', 'Fast-Paced', '#0ea5e9', 50, 1),
    ('gameplay', 'flow', 'Flow', '#22c55e', 60, 1),
    ('gameplay', 'gimmicky', 'Gimmicky', '#f59e0b', 70, 1),
    ('gameplay', 'high-cps', 'High CPS', '#14b8a6', 80, 1),
    ('gameplay', 'learny', 'Learny', '#8b5cf6', 90, 1),
    ('gameplay', 'memory', 'Memory', '#a855f7', 100, 1),
    ('gameplay', 'mirror', 'Mirror', '#64748b', 110, 1),
    ('gameplay', 'nerve-control', 'Nerve Control', '#f97316', 120, 1),
    ('gameplay', 'slow-paced', 'Slow-Paced', '#10b981', 130, 1),
    ('gameplay', 'timings', 'Timings', '#eab308', 140, 1),
    ('gameplay', 'unbalanced', 'Unbalanced', '#e11d48', 150, 1),
    ('other', '2p', '2P', '#f97316', 10, 1),
    ('other', 'circles', 'Circles', '#ec4899', 20, 1),
    ('other', 'nong', 'NONG', '#a855f7', 30, 1)
ON DUPLICATE KEY UPDATE
    category = VALUES(category),
    name = VALUES(name),
    color = VALUES(color),
    sort_order = VALUES(sort_order),
    is_active = 1;

-- 2. Users extensions (Subdivisions, Profile Showcase, Telegram, Notification Prefs, Font)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS subdivision_code VARCHAR(16) NULL,
    ADD COLUMN IF NOT EXISTS pinned_demon_ids VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS featured_video_url VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS telegram_chat_id VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS telegram_username VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS telegram_link_token VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS notification_prefs JSON NULL,
    ADD COLUMN IF NOT EXISTS preferred_font VARCHAR(40) NOT NULL DEFAULT 'inter';

-- 3. Clans extensions (Banners + Announcements)
ALTER TABLE clans
    ADD COLUMN IF NOT EXISTS banner_url VARCHAR(512) NULL,
    ADD COLUMN IF NOT EXISTS banner_animated_url VARCHAR(512) NULL,
    ADD COLUMN IF NOT EXISTS banner_position VARCHAR(32) NOT NULL DEFAULT 'center',
    ADD COLUMN IF NOT EXISTS announcement TEXT NULL;

-- 4. Submissions claim/lock for concurrent moderators
ALTER TABLE submissions
    ADD COLUMN IF NOT EXISTS claimed_by_user_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS claimed_at DATETIME NULL;

-- 5. User themes likes counter & font
ALTER TABLE user_themes
    ADD COLUMN IF NOT EXISTS font_family VARCHAR(40) NOT NULL DEFAULT 'inter',
    ADD COLUMN IF NOT EXISTS likes_count INT UNSIGNED NOT NULL DEFAULT 0;

-- 6. Upcoming / Unverified Demons
CREATE TABLE IF NOT EXISTS upcoming_demons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    creators VARCHAR(255) NOT NULL DEFAULT '',
    verifier VARCHAR(100) NOT NULL DEFAULT '',
    wr_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
    wr_holder VARCHAR(100) NULL,
    expected_rank VARCHAR(32) NULL,
    video_url VARCHAR(255) NULL,
    banner_url VARCHAR(512) NULL,
    status ENUM('verifying', 'decorating', 'open_verification', 'verified_soon') NOT NULL DEFAULT 'verifying',
    notes VARCHAR(255) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_upcoming_sort (sort_order, wr_percent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Roulette High Scores Leaderboard
CREATE TABLE IF NOT EXISTS roulette_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    player_name VARCHAR(64) NOT NULL,
    source_mode VARCHAR(64) NOT NULL DEFAULT 'main',
    score_reached TINYINT UNSIGNED NOT NULL DEFAULT 0,
    levels_cleared SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    skips_used SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    seed_code VARCHAR(32) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_roulette_score (source_mode, score_reached DESC, levels_cleared DESC),
    CONSTRAINT fk_roulette_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Level Comments & Reports (gated behind config/list.php features.comments_enabled)
CREATE TABLE IF NOT EXISTS comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demon_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    body TEXT NOT NULL,
    is_victor TINYINT(1) NOT NULL DEFAULT 0,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    reports_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_comments_demon (demon_id, is_hidden, created_at),
    CONSTRAINT fk_comments_demon FOREIGN KEY (demon_id) REFERENCES demons (id) ON DELETE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Staff Audit Logs
CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT UNSIGNED NULL,
    actor_username VARCHAR(64) NOT NULL,
    action VARCHAR(64) NOT NULL,
    entity_type VARCHAR(48) NOT NULL,
    entity_id VARCHAR(64) NULL,
    summary VARCHAR(255) NOT NULL,
    meta_json JSON NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_created (created_at DESC),
    KEY idx_audit_actor (actor_user_id),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Password Resets (Discord DM / Telegram / Admin One-Time Link)
CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    code_plain VARCHAR(12) NULL,
    channel ENUM('discord', 'telegram', 'admin_link') NOT NULL DEFAULT 'admin_link',
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_password_resets_token (token_hash),
    KEY idx_password_resets_user (user_id, expires_at),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Public Theme Likes
CREATE TABLE IF NOT EXISTS theme_likes (
    theme_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (theme_id, user_id),
    CONSTRAINT fk_theme_likes_theme FOREIGN KEY (theme_id) REFERENCES user_themes (id) ON DELETE CASCADE,
    CONSTRAINT fk_theme_likes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
