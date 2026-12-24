<?php
declare(strict_types=1);
$items = (array) ($achievements ?? []);
$isDemo = !empty($isDemo);
$ownedCount = count(array_filter($items, static fn (array $a): bool => !empty($a['is_owned'])));
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('achievements?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1><?= icon('trophy', 24) ?> <?= e(__('achievements.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('achievements.subtitle')) ?></p>
    </div>
    <?php if ($items !== []): ?>
        <div class="dll-pill is-success" style="font-size: 0.9rem; padding: 6px 14px;">
            <?= icon('check', 14) ?> <?= $ownedCount ?> / <?= count($items) ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($items === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('achievements.empty')) ?></p>
        <?php if (!$isDemo): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('achievements?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('achievements.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="dll-tabs" style="margin-bottom: 16px;">
        <button type="button" class="dll-tab-btn is-active" data-ach-filter="all"><?= e(__('filters.comp_all')) ?> (<?= count($items) ?>)</button>
        <button type="button" class="dll-tab-btn" data-ach-filter="unlocked"><?= e(__('achievements.unlocked_badge')) ?> (<?= $ownedCount ?>)</button>
        <button type="button" class="dll-tab-btn" data-ach-filter="locked"><?= e(__('achievements.locked_badge')) ?> (<?= count($items) - $ownedCount ?>)</button>
    </div>

    <div class="dll-ach-grid" id="dll-ach-grid">
        <?php foreach ($items as $ach): ?>
            <?php $owned = !empty($ach['is_owned']); ?>
            <article class="dll-card dll-ach-card <?= !empty($ach['is_active_badge']) ? 'is-active' : '' ?>" data-ach-owned="<?= $owned ? '1' : '0' ?>">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <?php if (!empty($ach['image_resolved'])): ?>
                        <img src="<?= e((string) $ach['image_resolved']) ?>" alt="" style="width: 48px; height: 48px; border-radius: 12px; object-fit: cover;">
                    <?php else: ?>
                        <span style="width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; background: <?= e((string) ($ach['color'] ?? '#6366f1')) ?>; color: #fff; opacity: <?= $owned ? '1' : '0.68' ?>;"><?= icon('star', 22) ?></span>
                    <?php endif; ?>
                    <div>
                        <strong><?= e((string) $ach['name']) ?></strong>
                        <div class="dll-muted" style="font-size: 0.78rem;">
                            <?= e(__('achievements.holders', ['count' => (int) $ach['holders_count'], 'pct' => (string) $ach['rarity_percent']])) ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($ach['description'])): ?>
                    <p class="dll-muted" style="margin: 4px 0 0; font-size: 0.86rem;"><?= e((string) $ach['description']) ?></p>
                <?php endif; ?>

                <div style="margin-top: auto; padding-top: 8px; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                    <?php if ($owned): ?>
                        <span class="dll-pill is-success"><?= icon('check', 13) ?> <?= e(__('achievements.unlocked_badge')) ?></span>
                        <?php if (!$isDemo): ?>
                            <button
                                type="button"
                                class="dll-btn dll-btn-sm <?= !empty($ach['is_active_badge']) ? '' : 'dll-btn-primary' ?>"
                                data-set-active-ach="<?= !empty($ach['is_active_badge']) ? 0 : (int) $ach['id'] ?>"
                            >
                                <?= e(!empty($ach['is_active_badge']) ? __('profile.clear_active_badge') : __('profile.set_active_badge')) ?>
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="dll-pill"><?= icon('lock', 12) ?> <?= e(__('achievements.locked_badge')) ?></span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <script>
    (() => {
        const btns = document.querySelectorAll('[data-ach-filter]');
        const cards = document.querySelectorAll('#dll-ach-grid [data-ach-owned]');
        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-ach-filter');
                btns.forEach((b) => b.classList.toggle('is-active', b === btn));
                cards.forEach((card) => {
                    const owned = card.getAttribute('data-ach-owned') === '1';
                    const show = mode === 'all' || (mode === 'unlocked' && owned) || (mode === 'locked' && !owned);
                    card.style.display = show ? '' : 'none';
                });
            });
        });
    })();
    </script>
    <script src="<?= e(asset('assets/js/profile-app.js')) ?>" defer></script>
<?php endif; ?>
