<?php
declare(strict_types=1);
$packs = (array) ($packs ?? []);
?>
<section class="dll-card dll-hero">
    <h1><?= icon('package', 24) ?> <?= e(__('packs.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 70ch;"><?= e(__('packs.subtitle')) ?></p>
</section>

<?php if ($packs === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('packs.empty')) ?></p>
        <?php if (empty($isDemo)): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('packs?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="dll-grid dll-grid-2">
        <?php foreach ($packs as $pack): ?>
            <?php
            $lvList = (array) ($pack['levels'] ?? []);
            $doneCnt = (int) ($pack['completed_count'] ?? 0);
            $totCnt = max(1, count($lvList));
            ?>
            <article class="dll-card" style="border-top: 4px solid <?= e((string) ($pack['color'] ?? '#6366f1')) ?>;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <h2 style="margin: 0;"><?= e((string) $pack['name']) ?></h2>
                    <?php if (!empty($pack['is_completed'])): ?>
                        <span class="dll-pill is-success"><?= icon('check', 13) ?> <?= e(__('packs.completed_badge')) ?></span>
                    <?php else: ?>
                        <span class="dll-pill"><?= $doneCnt ?> / <?= $totCnt ?></span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($pack['description'])): ?>
                    <p class="dll-muted" style="margin: 8px 0 12px; font-size: 0.9rem;"><?= e((string) $pack['description']) ?></p>
                <?php endif; ?>
                <div class="dll-completed-grid">
                    <?php foreach ($lvList as $lv): ?>
                        <a class="dll-completed-pill" href="<?= e((string) $lv['url']) ?>" style="<?= !empty($lv['completed']) ? 'border-color: var(--success);' : '' ?>">
                            <span class="dll-pos">#<?= (int) $lv['position'] ?></span>
                            <span><?= e((string) $lv['name']) ?></span>
                            <?php if (!empty($lv['completed'])): ?><span style="color: var(--success);"><?= icon('check', 13) ?></span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
