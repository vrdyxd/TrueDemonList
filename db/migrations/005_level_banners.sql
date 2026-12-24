-- Migration 005: Level Card & Hero Banners (Static + Animated on Hover)
-- Supports external HTTPS URLs or local relative asset paths (zero server image processing).
-- - banner_url: static preview image (PNG/JPG/WebP) OR standalone animated URL (GIF/WebP/MP4/WebM)
-- - banner_animated_url: optional dedicated animated asset played on hover/focus
-- - banner_position: CSS object-position focal point (e.g. 'center', 'top', '50% 30%')

ALTER TABLE demons
    ADD COLUMN banner_url VARCHAR(512) NULL AFTER thumbnail_url,
    ADD COLUMN banner_animated_url VARCHAR(512) NULL AFTER banner_url,
    ADD COLUMN banner_position VARCHAR(32) NOT NULL DEFAULT 'center' AFTER banner_animated_url;
