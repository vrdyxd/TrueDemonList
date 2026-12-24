<?php
declare(strict_types=1);

use App\Core\View;

$items = (array) ($items ?? []);
$isDemo = !empty($isDemo);
$demoSuffix = $isDemo ? '?demo=1' : '';
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('upcoming?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <span class="dll-badge"><?= icon('flame', 13) ?> <?= e(__('nav.upcoming')) ?></span>
        <h1 style="margin: 10px 0 6px;"><?= icon('flame', 24) ?> <?= e(__('upcoming.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('upcoming.subtitle')) ?></p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('submit?type=upcoming')) ?>"><?= icon('plus', 14) ?> <?= e(__('nav.submit_upcoming')) ?></a>
    </div>
</section>

<?php if ($items === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('upcoming.empty')) ?></p>
        <?php if (!$isDemo): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('upcoming?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="dll-levels-container" data-view="list">
        <?php foreach ($items as $idx => $u): ?>
            <?php
            $pos = $idx + 1;
            $topClass = $pos === 1 ? 'is-top1' : ($pos === 2 ? 'is-top2' : ($pos === 3 ? 'is-top3' : ''));
            $detailUrl = url('upcoming/' . (int) $u['id']) . $demoSuffix;
            $hasAnim = !empty($u['banner']['is_animated']);
            $wr = max(0, min(100, (int) ($u['wr_percent'] ?? 0)));
            ?>
            <article class="dll-level-card <?= $hasAnim ? 'has-animated-banner' : '' ?>" data-banner-card>
                <a class="dll-level-thumb" href="<?= e($detailUrl) ?>" aria-label="<?= e((string) $u['name']) ?>">
                    <span class="dll-rank-pill <?= $topClass ?>">#<?= $pos ?></span>
                    <?php if (!empty($u['thumbnail_url'])): ?>
                        <img src="<?= e((string) $u['thumbnail_url']) ?>" alt="<?= e((string) $u['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <div style="width:100%;height:100%;display:grid;place-items:center;color:var(--text-muted);font-weight:800;">#<?= $pos ?></div>
                    <?php endif; ?>
                    <span class="dll-level-thumb-play" aria-hidden="true"><?= icon('play', 18) ?></span>
                </a>

                <div class="dll-level-body">
                    <?= View::renderPartial('partials/level_banner', ['banner' => $u['banner'] ?? [], 'showBadge' => true]) ?>

                    <div class="dll-level-main">
                        <div class="dll-level-heading">
                            <span class="dll-inline-rank">#<?= $pos ?></span>
                            <h2 class="dll-level-title">
                                <a href="<?= e($detailUrl) ?>"><?= e((string) $u['name']) ?></a>
                            </h2>
                            <?php if (!empty($u['expected_rank'])): ?>
                                <span class="dll-badge"><?= e((string) $u['expected_rank']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="dll-level-sub">
                            <?php if (!empty($u['creators'])): ?>
                                <span><?= e(__('list.by_creator', ['creator' => (string) $u['creators']])) ?></span>
                            <?php endif; ?>
                            <span><?= e(__('level.verifier')) ?>: <strong><?= e((string) ($u['verifier'] ?: 'TBA')) ?></strong></span>
                            <span class="dll-pill"><?= e(__('upcoming.status_' . (string) ($u['status'] ?? 'verifying'))) ?></span>
                        </div>

                        <?php if (!empty($u['notes'])): ?>
                            <div class="dll-muted" style="font-size: 0.82rem; margin-top: 4px;"><?= e((string) $u['notes']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="dll-level-aside">
                        <div style="min-width: 112px; text-align: right;">
                            <div class="dll-score-main">WR: <?= $wr ?>%</div>
                            <div class="dll-score-sub"><?= e((string) ($u['wr_holder'] ?: ($u['verifier'] ?: 'TBA'))) ?></div>
                            <div class="dll-sync-bar" style="margin-top: 6px; height: 6px;">
                                <div style="width: <?= $wr ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
