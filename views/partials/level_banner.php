<?php
declare(strict_types=1);

/**
 * Reusable Banner Layer Partial (Static at Rest, Animates on Hover).
 * Expected variable: $banner (from LevelRepository::resolveBanner()).
 */
if (empty($banner) || empty($banner['has_banner'])) {
    return;
}

$pos = (string) ($banner['position'] ?? 'center');
$staticUrl = $banner['static_url'] ?? null;
$animatedUrl = $banner['animated_url'] ?? null;
$isAnimated = !empty($banner['is_animated']) && $animatedUrl !== null;
$mediaType = (string) ($banner['media_type'] ?? 'image');
$showBadge = $showBadge ?? true;
?>
<div class="dll-level-banner" aria-hidden="true">
    <?php if ($mediaType === 'video' && $isAnimated): ?>
        <?php if ($staticUrl !== null): ?>
            <img class="dll-banner-still" src="<?= e($staticUrl) ?>" alt="" loading="lazy" style="--banner-pos:<?= e($pos) ?>">
            <video
                class="dll-banner-animated"
                data-animated-src="<?= e($animatedUrl) ?>"
                muted
                loop
                playsinline
                preload="none"
                style="--banner-pos:<?= e($pos) ?>"
            ></video>
        <?php else: ?>
            <video
                class="dll-banner-animated is-standalone-video"
                src="<?= e($animatedUrl) ?>#t=0.001"
                data-animated-src="<?= e($animatedUrl) ?>"
                muted
                loop
                playsinline
                preload="metadata"
                style="--banner-pos:<?= e($pos) ?>"
            ></video>
        <?php endif; ?>
    <?php elseif ($isAnimated): ?>
        <?php if ($staticUrl !== null): ?>
            <img class="dll-banner-still" src="<?= e($staticUrl) ?>" alt="" loading="lazy" style="--banner-pos:<?= e($pos) ?>">
        <?php else: ?>
            <canvas
                class="dll-banner-still"
                data-freeze-src="<?= e($animatedUrl) ?>"
                data-banner-pos="<?= e($pos) ?>"
            ></canvas>
        <?php endif; ?>
        <img
            class="dll-banner-animated"
            data-animated-src="<?= e($animatedUrl) ?>"
            alt=""
            decoding="async"
            style="--banner-pos:<?= e($pos) ?>"
        >
    <?php elseif ($staticUrl !== null): ?>
        <img class="dll-banner-still" src="<?= e($staticUrl) ?>" alt="" loading="lazy" style="--banner-pos:<?= e($pos) ?>">
    <?php endif; ?>
    <div class="dll-banner-scrim"></div>
</div>
