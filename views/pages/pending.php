<?php
declare(strict_types=1);

use App\Core\View;

$items = (array) ($items ?? []);
$submissions = (array) ($submissions ?? []);
$isDemo = !empty($isDemo);
$demoSuffix = $isDemo ? '?demo=1' : '';
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('pending?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <span class="dll-badge"><?= icon('clock', 13) ?> <?= e(__('pending.badge')) ?></span>
        <h1 style="margin: 10px 0 6px;"><?= icon('clock', 24) ?> <?= e(__('pending.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('pending.subtitle')) ?></p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('list')) ?>"><?= icon('list', 14) ?> <?= e(__('nav.main_list')) ?></a>
        <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('submit?type=demon')) ?>"><?= icon('plus', 14) ?> <?= e(__('nav.submit_level')) ?></a>
    </div>
</section>

<?php if ($items === [] && $submissions === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('pending.empty')) ?></p>
        <?php if (!$isDemo): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('pending?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php if ($items !== []): ?>
        <div class="dll-levels-container" data-view="list" style="margin-bottom: 22px;">
            <?php foreach ($items as $idx => $p): ?>
                <?php
                $pos = $idx + 1;
                $topClass = $pos === 1 ? 'is-top1' : ($pos === 2 ? 'is-top2' : ($pos === 3 ? 'is-top3' : ''));
                $detailUrl = url('pending/' . (int) $p['id']) . $demoSuffix;
                $hasAnim = !empty($p['banner']['is_animated']);
                $st = (string) ($p['status'] ?? 'queued');
                $pillCls = $st === 'placing_soon' ? 'is-success' : ($st === 'voting' ? 'is-warn' : '');
                ?>
                <article class="dll-level-card <?= $hasAnim ? 'has-animated-banner' : '' ?>" data-banner-card>
                    <a class="dll-level-thumb" href="<?= e($detailUrl) ?>" aria-label="<?= e((string) $p['name']) ?>">
                        <span class="dll-rank-pill <?= $topClass ?>">#<?= $pos ?></span>
                        <?php if (!empty($p['thumbnail_url'])): ?>
                            <img src="<?= e((string) $p['thumbnail_url']) ?>" alt="<?= e((string) $p['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:grid;place-items:center;color:var(--text-muted);font-weight:800;">#<?= $pos ?></div>
                        <?php endif; ?>
                        <span class="dll-level-thumb-play" aria-hidden="true"><?= icon('play', 18) ?></span>
                    </a>

                    <div class="dll-level-body">
                        <?= View::renderPartial('partials/level_banner', ['banner' => $p['banner'] ?? [], 'showBadge' => true]) ?>

                        <div class="dll-level-main">
                            <div class="dll-level-heading">
                                <span class="dll-inline-rank">#<?= $pos ?></span>
                                <h2 class="dll-level-title">
                                    <a href="<?= e($detailUrl) ?>"><?= e((string) $p['name']) ?></a>
                                </h2>
                                <?php if (!empty($p['level_id'])): ?>
                                    <button type="button" class="dll-copy-btn" data-copy-text="<?= e((string) $p['level_id']) ?>" data-copy-msg="<?= e(__('common.copied')) ?>">
                                        <?= icon('copy', 12) ?> <span><?= e((string) $p['level_id']) ?></span>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="dll-level-sub">
                                <span><?= e(__('list.by_creator', ['creator' => (string) ($p['creators'] ?: ($p['publisher'] ?: '—'))])) ?></span>
                                <?php if (!empty($p['verifier'])): ?>
                                    <span><?= e(__('list.verified_by', ['verifier' => (string) $p['verifier']])) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($p['eta_label'])): ?>
                                    <span><?= e((string) $p['eta_label']) ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($p['notes'])): ?>
                                <div class="dll-muted" style="font-size: 0.82rem; margin-top: 4px;"><?= e((string) $p['notes']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="dll-level-aside" style="flex-direction: column; align-items: flex-end; gap: 6px;">
                            <?php if (!empty($p['expected_rank'])): ?>
                                <span class="dll-badge"><?= e((string) $p['expected_rank']) ?></span>
                            <?php endif; ?>
                            <span class="dll-pill <?= $pillCls ?>"><?= e(__('pending.status_' . $st)) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($submissions !== []): ?>
        <section class="dll-card">
            <h2 style="margin: 0 0 12px;"><?= icon('inbox', 18) ?> <?= e(__('pending.community_proposals')) ?> (<?= count($submissions) ?>)</h2>
            <ul class="dll-kv-list" style="margin: 0;">
                <?php foreach ($submissions as $sub): ?>
                    <li class="dll-kv-item">
                        <div>
                            <strong><?= e((string) $sub['demon_name']) ?></strong>
                            <?php if (!empty($sub['publisher'])): ?>
                                <span class="dll-muted"> · <?= e((string) $sub['publisher']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($sub['notes'])): ?>
                                <div class="dll-muted" style="font-size: 0.8rem;"><?= e((string) $sub['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            <span class="dll-pill is-warn"><?= e(__('submit.status_pending')) ?></span>
                            <?php if (!empty($sub['video_url'])): ?>
                                <a class="dll-btn dll-btn-sm" href="<?= e((string) $sub['video_url']) ?>" target="_blank" rel="noopener noreferrer"><?= icon('play', 13) ?></a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
<?php endif; ?>
