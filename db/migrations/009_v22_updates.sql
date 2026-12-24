-- True DemonList.2 Updates:
--   - Newgrounds Song ID on demons, upcoming_demons, pending_levels (copyable on detail pages)
--   - Staff public contact fields on users (for /contacts page & Profile Edit)
--   - Role-specific answers JSON on staff_applications

ALTER TABLE `demons`
    ADD COLUMN IF NOT EXISTS `song_id` VARCHAR(32) DEFAULT NULL AFTER `song`;

ALTER TABLE `upcoming_demons`
    ADD COLUMN IF NOT EXISTS `song_id` VARCHAR(32) DEFAULT NULL AFTER `song`;

ALTER TABLE `pending_levels`
    ADD COLUMN IF NOT EXISTS `song_id` VARCHAR(32) DEFAULT NULL AFTER `song`;

ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `contact_telegram` VARCHAR(120) DEFAULT NULL AFTER `telegram_channel`,
    ADD COLUMN IF NOT EXISTS `contact_discord` VARCHAR(100) DEFAULT NULL AFTER `contact_telegram`,
    ADD COLUMN IF NOT EXISTS `contact_vk` VARCHAR(160) DEFAULT NULL AFTER `contact_discord`,
    ADD COLUMN IF NOT EXISTS `contact_role_label` VARCHAR(60) DEFAULT NULL AFTER `contact_vk`,
    ADD COLUMN IF NOT EXISTS `show_in_contacts` TINYINT(1) NOT NULL DEFAULT 1 AFTER `contact_role_label`;

ALTER TABLE `staff_applications`
    ADD COLUMN IF NOT EXISTS `answers_json` TEXT DEFAULT NULL AFTER `motivation`;
