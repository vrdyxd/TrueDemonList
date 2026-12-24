-- Migration 002: Level Tags, Community Ratings (Victors Only), and Position History

CREATE TABLE IF NOT EXISTS tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category ENUM('version', 'length', 'gameplay', 'mode', 'other') NOT NULL DEFAULT 'gameplay',
    slug VARCHAR(64) NOT NULL,
    name VARCHAR(64) NOT NULL,
    color CHAR(7) NOT NULL DEFAULT '#6366f1',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tags_slug (slug),
    KEY idx_tags_category_sort (category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS demon_tags (
    demon_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    added_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (demon_id, tag_id),
    KEY idx_demon_tags_tag (tag_id),
    CONSTRAINT fk_demon_tags_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_demon_tags_tag
        FOREIGN KEY (tag_id)
        REFERENCES tags (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_demon_tags_user
        FOREIGN KEY (added_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed exact 43 Geometry Dash tag catalog
INSERT IGNORE INTO tags (category, slug, name, color, sort_order) VALUES
    -- Versions (10)
    ('version', 'v1-5', '1.5', '#f472b6', 10),
    ('version', 'v1-6', '1.6', '#e879f9', 20),
    ('version', 'v1-6ps', '1.6PS', '#d946ef', 25),
    ('version', 'v1-7', '1.7', '#d8b4fe', 30),
    ('version', 'v1-8', '1.8', '#c084fc', 40),
    ('version', 'v1-9', '1.9', '#a78bfa', 50),
    ('version', 'v1-9ps', '1.9PS', '#9333ea', 55),
    ('version', 'v2-0', '2.0', '#818cf8', 60),
    ('version', 'v2-1', '2.1', '#60a5fa', 70),
    ('version', 'v2-2', '2.2', '#38bdf8', 80),
    -- Length (5)
    ('length', 'medium', 'Medium', '#34d399', 10),
    ('length', 'long', 'Long', '#10b981', 20),
    ('length', 'xl', 'XL', '#f59e0b', 30),
    ('length', 'xxl', 'XXL', '#ef4444', 40),
    ('length', 'xxl-plus', 'XXL+', '#dc2626', 50),
    -- Modes (10)
    ('mode', 'ball', 'Ball', '#f87171', 10),
    ('mode', 'cube', 'Cube', '#4ade80', 20),
    ('mode', 'new-swing', 'New Swing', '#fb923c', 30),
    ('mode', 'old-swing', 'Old Swing', '#f97316', 35),
    ('mode', 'overall', 'Overall', '#6366f1', 40),
    ('mode', 'robot', 'Robot', '#94a3b8', 50),
    ('mode', 'ship', 'Ship', '#ec4899', 60),
    ('mode', 'spider', 'Spider', '#c084fc', 70),
    ('mode', 'ufo', 'UFO', '#facc15', 80),
    ('mode', 'wave', 'Wave', '#06b6d4', 90),
    -- Gameplay (15)
    ('gameplay', 'bossfight', 'Bossfight', '#f43f5e', 10),
    ('gameplay', 'chokepoints', 'Chokepoints', '#ef4444', 20),
    ('gameplay', 'clicksync', 'Clicksync', '#22d3ee', 30),
    ('gameplay', 'duals', 'Duals', '#38bdf8', 40),
    ('gameplay', 'fast-paced', 'Fast-Paced', '#0ea5e9', 50),
    ('gameplay', 'flow', 'Flow', '#22c55e', 60),
    ('gameplay', 'gimmicky', 'Gimmicky', '#f59e0b', 70),
    ('gameplay', 'high-cps', 'High CPS', '#14b8a6', 80),
    ('gameplay', 'learny', 'Learny', '#8b5cf6', 90),
    ('gameplay', 'memory', 'Memory', '#a855f7', 100),
    ('gameplay', 'mirror', 'Mirror', '#64748b', 110),
    ('gameplay', 'nerve-control', 'Nerve Control', '#f97316', 120),
    ('gameplay', 'slow-paced', 'Slow-Paced', '#10b981', 130),
    ('gameplay', 'timings', 'Timings', '#eab308', 140),
    ('gameplay', 'unbalanced', 'Unbalanced', '#e11d48', 150),
    -- Other (3)
    ('other', '2p', '2P', '#f97316', 10),
    ('other', 'circles', 'Circles', '#ec4899', 20),
    ('other', 'nong', 'NONG', '#a855f7', 30);

-- Community ratings (1..10 scale; application enforces 100% victors-only)
CREATE TABLE IF NOT EXISTS demon_ratings (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demon_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    gameplay TINYINT UNSIGNED NOT NULL,
    decoration TINYINT UNSIGNED NOT NULL,
    fun TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_demon_ratings_demon_user (demon_id, user_id),
    KEY idx_demon_ratings_user (user_id),
    CONSTRAINT fk_demon_ratings_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_demon_ratings_user
        FOREIGN KEY (user_id)
        REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Position history log (tracks every placement, move, and legacy transition)
CREATE TABLE IF NOT EXISTS position_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    demon_id INT UNSIGNED NOT NULL,
    old_position INT UNSIGNED NULL,
    new_position INT UNSIGNED NOT NULL,
    action ENUM('added', 'moved', 'removed', 'legacy', 'restored') NOT NULL DEFAULT 'moved',
    changed_by_user_id INT UNSIGNED NULL,
    note VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_position_history_demon_created (demon_id, created_at),
    KEY idx_position_history_created (created_at),
    KEY idx_position_history_user (changed_by_user_id),
    CONSTRAINT fk_position_history_demon
        FOREIGN KEY (demon_id)
        REFERENCES demons (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_position_history_user
        FOREIGN KEY (changed_by_user_id)
        REFERENCES users (id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
