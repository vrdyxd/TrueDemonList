<?php
declare(strict_types=1);
$groups = (array) ($groups ?? []);
$isDemo = !empty($isDemo);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('changelog?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1 style="margin: 0 0 6px;"><?= icon('history', 24) ?> <?= e(__('changelog.title')) ?></h1>
        <p class="dll-muted" style="margin: 0;"><?= e(__('changelog.subtitle')) ?></p>
    </div>
    <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('changelog.xml')) ?>"><?= icon('rss', 14) ?> RSS Feed</a>
</section>

<?php if ($groups === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('changelog.empty')) ?></p>
        <?php if (!$isDemo): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('changelog?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php foreach ($groups as $date => $entries): ?>
        <section class="dll-card" style="margin-bottom: 14px;">
            <h2 style="margin: 0 0 12px; font-size: 1.05rem; color: var(--accent);"><?= e((string) $date) ?></h2>
            <ul class="dll-kv-list" style="margin: 0;">
                <?php foreach ($entries as $entry): ?>
                    <?php
                    $act = (string) ($entry['action'] ?? 'added');
                    $pillCls = match ($act) {
                        'added' => 'is-success',
                        'raised' => 'is-accent',
                        'lowered' => 'is-warn',
                        'swapped' => 'is-info',
                        'removed' => 'is-danger',
                        default => '',
                    };
                    ?>
                    <li class="dll-kv-item">
                        <div>
                            <span class="dll-pill <?= $pillCls ?>"><?= e(__('changelog.action_' . $act)) ?></span>
                            <a href="<?= e((string) ($entry['url'] ?? '#')) ?>" style="font-weight: 700; margin-left: 6px;">
                                <?= e((string) $entry['demon_name']) ?>
                            </a>
                            <?php if (!empty($entry['note'])): ?>
                                <span class="dll-muted" style="font-size: 0.85rem;"> · <?= e((string) $entry['note']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-weight: 700; flex-shrink: 0;">
                            <?php if ($act === 'removed'): ?>
                                <span style="color: var(--danger);">#<?= (int) ($entry['old_position'] ?? 0) ?></span>
                            <?php elseif ($entry['old_position'] !== null && $entry['new_position'] !== null): ?>
                                #<?= (int) $entry['old_position'] ?> <?= icon('arrow-right', 13) ?> <span style="color: var(--accent);">#<?= (int) $entry['new_position'] ?></span>
                            <?php else: ?>
                                <span style="color: var(--success);">NEW #<?= (int) $entry['new_position'] ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
