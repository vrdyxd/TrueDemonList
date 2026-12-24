<?php
declare(strict_types=1);

use App\Core\Config;

$mode = (string) ($mode ?? 'player');
$siteName = (string) Config::get('list.name', 'True DemonList');
$accent = (string) Config::get('list.colors.accent', '#6366f1');
$refresh = max(10, min(300, (int) ($refresh ?? 30)));
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="<?= $refresh ?>">
<title><?= e($siteName) ?> OBS Overlay</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
html, body {
    background: transparent !important;
    font-family: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    color: #f8fafc;
    overflow: hidden;
}
.obs-card {
    display: inline-flex;
    align-items: center;
    gap: 14px;
    padding: 12px 18px;
    border-radius: 16px;
    background: rgba(11, 15, 26, 0.84);
    border: 1.5px solid rgba(255,255,255,0.16);
    box-shadow: 0 12px 32px rgba(0,0,0,0.45);
    backdrop-filter: blur(12px);
}
.obs-badge {
    padding: 6px 12px;
    border-radius: 999px;
    background: <?= e($accent) ?>;
    color: #fff;
    font-weight: 900;
    font-size: 18px;
    line-height: 1;
}
.obs-main { display: flex; flex-direction: column; gap: 3px; }
.obs-title { font-size: 20px; font-weight: 800; letter-spacing: -0.02em; display: flex; align-items: center; gap: 8px; }
.obs-clan { color: <?= e($accent) ?>; font-weight: 800; }
.obs-sub { font-size: 13px; color: #94a3b8; font-weight: 600; display: flex; gap: 10px; }
.obs-sub strong { color: #f8fafc; }
.obs-site { font-size: 10px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: <?= e($accent) ?>; }
</style>
</head>
<body>
<?php if ($mode === 'level' && !empty($level)): ?>
    <div class="obs-card">
        <span class="obs-badge">#<?= (int) $level['position'] ?></span>
        <div class="obs-main">
            <span class="obs-site"><?= e($siteName) ?></span>
            <div class="obs-title"><?= e((string) $level['name']) ?></div>
            <div class="obs-sub">
                <span>100%: <strong><?= e(number_format((float) $level['score_full'], 2)) ?> pts</strong></span>
                <?php if ($level['score_list_percent'] !== null): ?>
                    <span>List <?= (int) $level['requirement'] ?>%: <strong><?= e(number_format((float) $level['score_list_percent'], 2)) ?> pts</strong></span>
                <?php endif; ?>
                <span>Victors: <strong><?= (int) ($level['victor_count'] ?? 0) ?></strong></span>
            </div>
        </div>
    </div>
<?php elseif (!empty($profile)): ?>
    <div class="obs-card">
        <span class="obs-badge">#<?= !empty($profile['world_rank']) ? (int) $profile['world_rank'] : '—' ?></span>
        <div class="obs-main">
            <span class="obs-site"><?= e($siteName) ?></span>
            <div class="obs-title">
                <?php if (!empty($profile['primary_clan']['tag'])): ?>
                    <span class="obs-clan">[<?= e((string) $profile['primary_clan']['tag']) ?>]</span>
                <?php endif; ?>
                <span><?= e((string) $profile['display_name']) ?></span>
            </div>
            <div class="obs-sub">
                <span>Points: <strong><?= e(number_format((float) $profile['points'], 2)) ?></strong></span>
                <?php if (!empty($profile['hardest'])): ?>
                    <span>Hardest: <strong>#<?= (int) $profile['hardest']['position'] ?> <?= e((string) $profile['hardest']['name']) ?></strong></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="obs-card"><div class="obs-main"><div class="obs-title">Not found</div></div></div>
<?php endif; ?>
</body>
</html>
