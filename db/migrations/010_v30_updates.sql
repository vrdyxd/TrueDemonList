-- True DemonList v3.0 Updates:
--   - Custom user-authored levels inside Custom Lists (demon_id nullable + custom_* fields)
--   - Preserve video_bg_url and font_family on published community themes
--   - Play Later / To-Do Queue bookmarks with priority order (user_todo_levels)
--   - Daily text-digest queue for Extended & Advanced list announcements (daily_announcements)

ALTER TABLE `custom_list_levels`
    MODIFY COLUMN `demon_id` INT UNSIGNED DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `custom_name` VARCHAR(120) DEFAULT NULL AFTER `demon_id`,
    ADD COLUMN IF NOT EXISTS `custom_creator` VARCHAR(120) DEFAULT NULL AFTER `custom_name`,
    ADD COLUMN IF NOT EXISTS `custom_level_id` VARCHAR(32) DEFAULT NULL AFTER `custom_creator`,
    ADD COLUMN IF NOT EXISTS `custom_video_url` VARCHAR(255) DEFAULT NULL AFTER `custom_level_id`;

ALTER TABLE `user_themes`
    ADD COLUMN IF NOT EXISTS `video_bg_url` VARCHAR(512) DEFAULT NULL AFTER `background_style`,
    ADD COLUMN IF NOT EXISTS `custom_google_font` VARCHAR(80) DEFAULT NULL AFTER `video_bg_url`;

CREATE TABLE IF NOT EXISTS `user_todo_levels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `demon_id` INT UNSIGNED NOT NULL,
    `priority` INT UNSIGNED NOT NULL DEFAULT 1,
    `note` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_todo` (`user_id`, `demon_id`),
    KEY `idx_todo_user_prio` (`user_id`, `priority`),
    CONSTRAINT `fk_todo_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_todo_demon` FOREIGN KEY (`demon_id`) REFERENCES `demons`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `daily_announcements` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `tier` VARCHAR(24) NOT NULL DEFAULT 'extended',
    `action` VARCHAR(24) NOT NULL DEFAULT 'added',
    `message_text` TEXT NOT NULL,
    `link_url` VARCHAR(255) DEFAULT NULL,
    `posted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_daily_ann_posted` (`posted_at`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
