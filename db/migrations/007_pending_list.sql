-- Migration 007: Pending List (verified levels queued for imminent list placement)

CREATE TABLE IF NOT EXISTS pending_levels (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    creators VARCHAR(255) NOT NULL DEFAULT '',
    publisher VARCHAR(100) NOT NULL DEFAULT '',
    verifier VARCHAR(100) NOT NULL DEFAULT '',
    level_id VARCHAR(32) NULL,
    expected_rank VARCHAR(32) NULL,
    expected_position SMALLINT UNSIGNED NULL,
    status ENUM('queued', 'voting', 'placing_soon', 'placed') NOT NULL DEFAULT 'queued',
    video_url VARCHAR(255) NULL,
    banner_url VARCHAR(512) NULL,
    eta_label VARCHAR(64) NULL,
    notes VARCHAR(255) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    created_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_pending_status_sort (status, sort_order, expected_position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
