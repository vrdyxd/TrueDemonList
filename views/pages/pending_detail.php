<?php
declare(strict_types=1);

use App\Core\View;

$isDemo = !empty($isDemo);
$demoSuffix = $isDemo ? '?demo=1' : '';
$hasAnim = !empty($level['banner']['is_animated']);
$ytId = $level['youtube_id'] ?? null;
$st = (string) ($level['status'] ?? 'queued');
$pillCls = $st === 'placing_soon' ? 'is-success' : ($st === 'voting' ? 'is-warn' : '');
$pos = (int) ($level['list_index'] ?? 1);
$topClass = $pos === 1 ? 'is-top1' : ($pos === 2 ? 'is-top2' : ($pos === 3 ? 'is-top3' : ''));
$creatorsList = (array) ($level['creators_list'] ?? []);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('pending?demo=1')) ?>">← <?= e(__('pending.title')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-level-hero <?= $hasAnim ? 'has-animated-banner' : '' ?>" data-banner-card>
    <?= View::renderPartial('partials/level_banner', ['banner' => $level['banner'] ?? [], 'showBadge' => true]) ?>

    <div class="dll-level-hero-grid">
        <div>
            <div class="dll-rank-nav">
                <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('pending')) ?>">← <?= e(__('pending.title')) ?></a>
                <span class="dll-rank-pill <?= $topClass ?>" style="position: static;">#<?= $pos ?></span>
                <?php if (!empty($level['expected_rank'])): ?>
                    <span class="dll-badge"><?= e(__('pending.expected_rank')) ?>: <?= e((string) $level['expected_rank']) ?></span>
                <?php endif; ?>
                <span class="dll-pill <?= $pillCls ?>"><?= e(__('pending.status_' . $st)) ?></span>

                <?php if (!empty($level['prev_id'])): ?>
                    <a class="dll-btn dll-btn-sm" href="<?= e(url('pending/' . (int) $level['prev_id']) . $demoSuffix) ?>">← <?= e(__('common.prev')) ?></a>
                <?php endif; ?>
                <?php if (!empty($level['next_id'])): ?>
                    <a class="dll-btn dll-btn-sm" href="<?= e(url('pending/' . (int) $level['next_id']) . $demoSuffix) ?>"><?= e(__('common.next')) ?> →</a>
                <?php endif; ?>
            </div>

            <h1><?= e((string) $level['name']) ?></h1>

            <div class="dll-creators-line">
                <span><?= e(__('level.creators')) ?>:</span>
                <?php if ($creatorsList !== []): ?>
                    <?php foreach ($creatorsList as $creatorName): ?>
                        <a class="dll-creator-link" href="<?= e(url('creators/' . rawurlencode((string) $creatorName) . $demoSuffix)) ?>"><?= e((string) $creatorName) ?></a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span><?= e((string) ($level['creators'] ?: '—')) ?></span>
                <?php endif; ?>
            </div>

            <div class="dll-creators-line">
                <span><?= e(__('level.verifier')) ?>:</span>
                <?php if (!empty($level['verifier'])): ?>
                    <a class="dll-creator-link" href="<?= e(url('creators/' . rawurlencode((string) $level['verifier']) . $demoSuffix)) ?>"><?= e((string) $level['verifier']) ?></a>
                <?php else: ?>
                    <span>—</span>
                <?php endif; ?>

                <?php if (!empty($level['publisher'])): ?>
                    <span style="margin-left: 6px;"><?= e(__('level.publisher')) ?>:</span>
                    <a class="dll-creator-link" href="<?= e(url('creators/' . rawurlencode((string) $level['publisher']) . $demoSuffix)) ?>"><?= e((string) $level['publisher']) ?></a>
                <?php endif; ?>
            </div>

            <?php if (!empty($level['description']) || !empty($level['notes'])): ?>
                <p class="dll-muted" style="margin: 12px 0 0; max-width: 62ch;">
                    <?= e((string) ($level['description'] ?: $level['notes'])) ?>
                </p>
            <?php endif; ?>
        </div>

        <div>
            <?php if ($ytId !== null): ?>
                <div id="dll-video-facade" class="dll-video-facade" data-youtube-id="<?= e($ytId) ?>" role="button" tabindex="0" aria-label="<?= e(__('level.play_verification')) ?>">
                    <img src="https://i.ytimg.com/vi/<?= e($ytId) ?>/hqdefault.jpg" alt="<?= e((string) $level['name']) ?>" loading="lazy">
                    <button type="button" class="dll-video-play-btn" aria-label="<?= e(__('level.play_verification')) ?>">▶</button>
                </div>
            <?php elseif (!empty($level['video_url'])): ?>
                <a class="dll-btn dll-btn-primary" href="<?= e((string) $level['video_url']) ?>" target="_blank" rel="noopener noreferrer">
                    ▶ <?= e(__('level.open_youtube')) ?> ↗
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Pending Level Info Grid -->
<dl class="dll-info-grid">
    <div class="dll-info-tile">
        <dt><?= e(__('level.id')) ?></dt>
        <dd>
            <span><?= !empty($level['level_id']) ? e((string) $level['level_id']) : '—' ?></span>
            <?php if (!empty($level['level_id'])): ?>
                <button type="button" id="dll-copy-level-id" class="dll-btn dll-btn-sm" data-copy-value="<?= e((string) $level['level_id']) ?>">
                    <?= e(__('common.copy')) ?>
                </button>
            <?php endif; ?>
        </dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('pending.expected_rank')) ?></dt>
        <dd style="color: var(--accent);"><?= e((string) ($level['expected_rank'] ?: (!empty($level['expected_position']) ? '#' . (int) $level['expected_position'] : '—'))) ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('upcoming.status_label')) ?></dt>
        <dd><span class="dll-pill <?= $pillCls ?>"><?= e(__('pending.status_' . $st)) ?></span></dd>
    </div>

    <div class="dll-info-tile">
        <dt>ETA</dt>
        <dd><?= !empty($level['eta_label']) ? e((string) $level['eta_label']) : '—' ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.password')) ?></dt>
        <dd><?= !empty($level['level_password']) ? e((string) $level['level_password']) : __('level.password_free') ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.length')) ?></dt>
        <dd><?= !empty($level['level_length']) ? e((string) $level['level_length']) : '—' ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.objects')) ?></dt>
        <dd><?= !empty($level['object_count']) ? e(number_format((int) $level['object_count'])) : '—' ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.version')) ?></dt>
        <dd><?= !empty($level['gd_version']) ? e((string) $level['gd_version']) : '—' ?></dd>
    </div>
</dl>

<?php if (!empty($level['song']) || !empty($level['song_id']) || (!empty($level['notes']) && !empty($level['description']) && $level['notes'] !== $level['description'])): ?>
    <section class="dll-card">
        <?php if (!empty($level['song']) || !empty($level['song_id'])): ?>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 8px;">
                <strong><?= e(__('level.song')) ?>:</strong>
                <span><?= e((string) ($level['song'] ?: '—')) ?></span>
                <?php if (!empty($level['song_id'])): ?>
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        data-copy-text="<?= e((string) $level['song_id']) ?>"
                        data-copy-msg="<?= e(__('level.song_id_copied', ['id' => (string) $level['song_id']])) ?>"
                    >
                        <?= icon('copy', 12) ?> <span>NG ID: <?= e((string) $level['song_id']) ?></span>
                    </button>
                    <a class="dll-btn dll-btn-sm" href="https://www.newgrounds.com/audio/listen/<?= e(rawurlencode((string) $level['song_id'])) ?>" target="_blank" rel="noopener noreferrer"><?= icon('external', 12) ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($level['notes'])): ?>
            <p class="dll-muted" style="margin: 0;"><?= e((string) $level['notes']) ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<script src="<?= e(asset('assets/js/level-detail.js')) ?>" defer></script>
