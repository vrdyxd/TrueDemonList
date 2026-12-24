-- Migration 008: v2.1 Expansion
-- Telegram Channel in Profile, Expanded Submission Types (pack, idea, upcoming, opinion),
-- Staff Applications (list_helper, list_editor, exposer), Rich Metadata on Upcoming & Pending Levels,
-- and Built-in 24-Achievement Catalog

-- 1. Telegram Channel on Users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS telegram_channel VARCHAR(255) NULL;

-- 2. Expand submissions types & structured payload
ALTER TABLE submissions
    MODIFY COLUMN type ENUM('demon', 'completion', 'pack', 'idea', 'upcoming', 'opinion') NOT NULL DEFAULT 'completion';

ALTER TABLE submissions
    ADD COLUMN IF NOT EXISTS payload_json TEXT NULL;

-- 3. Staff Applications (List Helper / List Editor / Exposer)
CREATE TABLE IF NOT EXISTS staff_applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    username VARCHAR(64) NOT NULL,
    role_applied ENUM('list_helper', 'list_editor', 'exposer') NOT NULL DEFAULT 'list_helper',
    discord_handle VARCHAR(80) NOT NULL,
    telegram_handle VARCHAR(80) NULL,
    age_timezone VARCHAR(80) NULL,
    hardest_demon VARCHAR(120) NULL,
    experience TEXT NOT NULL,
    motivation TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    review_note VARCHAR(255) NULL,
    reviewed_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_staff_app_status (status, created_at),
    KEY idx_staff_app_user (user_id),
    CONSTRAINT fk_staff_app_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE SET NULL,
    CONSTRAINT fk_staff_app_reviewer
        FOREIGN KEY (reviewed_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Rich Level Metadata on upcoming_demons & pending_levels (for full Level Detail pages)
ALTER TABLE upcoming_demons
    ADD COLUMN IF NOT EXISTS publisher VARCHAR(120) NULL,
    ADD COLUMN IF NOT EXISTS level_id VARCHAR(32) NULL,
    ADD COLUMN IF NOT EXISTS level_password VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS level_length VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS object_count INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS gd_version VARCHAR(16) NULL,
    ADD COLUMN IF NOT EXISTS song VARCHAR(160) NULL,
    ADD COLUMN IF NOT EXISTS description TEXT NULL,
    ADD COLUMN IF NOT EXISTS wr_video_url VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS banner_animated_url VARCHAR(512) NULL,
    ADD COLUMN IF NOT EXISTS banner_position VARCHAR(32) NOT NULL DEFAULT 'center';

ALTER TABLE pending_levels
    ADD COLUMN IF NOT EXISTS level_password VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS level_length VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS object_count INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS gd_version VARCHAR(16) NULL,
    ADD COLUMN IF NOT EXISTS song VARCHAR(160) NULL,
    ADD COLUMN IF NOT EXISTS description TEXT NULL,
    ADD COLUMN IF NOT EXISTS banner_animated_url VARCHAR(512) NULL,
    ADD COLUMN IF NOT EXISTS banner_position VARCHAR(32) NOT NULL DEFAULT 'center';

-- 5. Seed 24 Built-in Community & Milestone Achievements
INSERT IGNORE INTO achievements (slug, name, description, color, is_active) VALUES
    ('first-blood', 'First Blood', 'Have your first record accepted on the list.', '#22c55e', 1),
    ('demon-hunter', 'Demon Hunter', 'Complete 5 levels on the list at 100%.', '#10b981', 1),
    ('extreme-grinder', 'Extreme Grinder', 'Complete 15 levels on the list at 100%.', '#14b8a6', 1),
    ('list-veteran', 'List Veteran', 'Complete 30 levels on the list at 100%.', '#0ea5e9', 1),
    ('centurion', 'Centurion', 'Complete 50 levels on the list at 100%.', '#3b82f6', 1),
    ('extended-conqueror', 'Extended Conqueror', 'Beat a level ranked inside the Top 150.', '#6366f1', 1),
    ('main-list-member', 'Main List Member', 'Beat a level ranked inside the Top 75.', '#8b5cf6', 1),
    ('top-25-contender', 'Top 25 Contender', 'Beat a level ranked inside the Top 25.', '#a855f7', 1),
    ('top-10-legend', 'Top 10 Legend', 'Beat a level ranked inside the Top 10.', '#d946ef', 1),
    ('top-3-titan', 'Top 3 Titan', 'Beat a level ranked inside the Top 3.', '#f43f5e', 1),
    ('list-legend', 'List Legend', 'Beat or verify the #1 demon on the list.', '#f59e0b', 1),
    ('first-verification', 'First Verification', 'Verify an official level placed on the list.', '#eab308', 1),
    ('master-verifier', 'Master Verifier', 'Verify 3 or more levels placed on the list.', '#f97316', 1),
    ('list-creator', 'List Creator', 'Create or publish a level placed on the list.', '#ec4899', 1),
    ('community-architect', 'Community Architect', 'Create or publish 3+ levels placed on the list.', '#db2777', 1),
    ('wave-demon', 'Wave Demon', 'Complete 5 Wave-tagged extremes on the list.', '#06b6d4', 1),
    ('ship-ace', 'Ship Ace', 'Complete 5 Ship-tagged extremes on the list.', '#ec4899', 1),
    ('memory-savant', 'Memory Savant', 'Complete 3 Memory-tagged extremes on the list.', '#a855f7', 1),
    ('endurance-runner', 'Endurance Runner', 'Complete 5 XL/XXL/XXL+ extremes on the list.', '#ef4444', 1),
    ('timing-specialist', 'Timing Specialist', 'Complete 5 Timings-tagged extremes on the list.', '#eab308', 1),
    ('pack-starter', 'Pack Starter', 'Complete your first approved level pack at 100%.', '#38bdf8', 1),
    ('pack-master', 'Pack Master', 'Complete 5 approved level packs at 100%.', '#6366f1', 1),
    ('clan-pioneer', 'Clan Pioneer', 'Join or found an active clan on the platform.', '#4ade80', 1),
    ('roulette-champion', 'Roulette Champion', 'Reach 100% in a Classic Demonlist Roulette run.', '#facc15', 1);
