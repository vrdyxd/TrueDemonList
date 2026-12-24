<?php
declare(strict_types=1);
$clans = (array) ($clans ?? []);
$invites = (array) ($userInvites ?? []);
$isDemo = !empty($isDemo);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('clans?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1><?= icon('shield', 24) ?> <?= e(__('clans.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('clans.subtitle')) ?></p>
    </div>
    <a class="dll-btn dll-btn-primary" href="<?= e(url('my-clans')) ?>">
        <?= icon('shield', 15) ?><span><?= e(__('nav.my_clans')) ?></span>
    </a>
</section>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<?php if ($invites !== []): ?>
    <section class="dll-card" style="margin-bottom: 18px; border-color: var(--accent);">
        <h3 style="margin: 0 0 10px;"><?= icon('mail', 16) ?> <?= e(__('clans.pending_invites_title')) ?></h3>
        <ul class="dll-kv-list" style="margin: 0;">
            <?php foreach ($invites as $inv): ?>
                <li class="dll-kv-item">
                    <span>
                        <span class="dll-clan-tag">[<?= e((string) $inv['tag']) ?>]</span>
                        <a href="<?= e(url('clans/' . rawurlencode((string) $inv['slug']))) ?>" style="font-weight: 700;">
                            <?= e((string) $inv['name']) ?>
                        </a>
                    </span>
                    <div style="display: flex; gap: 6px;">
                        <form method="post" action="<?= e(url('clans/' . rawurlencode((string) $inv['slug']) . '/action')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="act" value="accept_invite">
                            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('clans.accept_invite')) ?></button>
                        </form>
                        <form method="post" action="<?= e(url('clans/' . rawurlencode((string) $inv['slug']) . '/action')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="act" value="decline_invite">
                            <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.decline_invite')) ?></button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- Full-Width Clans Directory (Instant Live Search without Apply button) -->
<section class="dll-card">
    <div style="display: flex; gap: 8px; margin-bottom: 16px;">
        <input type="search" id="dll-clans-live-search" class="dll-input" value="<?= e((string) ($searchQuery ?? '')) ?>" placeholder="<?= e(__('clans.search_placeholder')) ?>" autocomplete="off">
    </div>

    <?php if ($clans === []): ?>
        <div class="dll-empty-state">
            <p class="dll-muted"><?= e(__('clans.empty')) ?></p>
            <?php if (!$isDemo): ?>
                <a class="dll-btn dll-btn-primary" href="<?= e(url('clans?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('clans.try_demo_btn')) ?></a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div id="dll-clans-grid" class="dll-grid" style="gap: 12px;">
            <?php foreach ($clans as $c): ?>
                <a class="dll-card" data-clan-item="<?= e(mb_strtolower((string) $c['tag'] . ' ' . (string) $c['name'] . ' ' . (string) ($c['description'] ?? ''), 'UTF-8')) ?>" href="<?= e((string) $c['url']) ?>" style="display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 16px; border-left: 4px solid <?= e((string) ($c['accent_color'] ?? '#6366f1')) ?>; color: var(--text);">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <strong class="dll-muted">#<?= (int) $c['rank'] ?></strong>
                        <img class="dll-avatar-sm" style="width: 44px; height: 44px;" src="<?= e((string) $c['avatar_resolved']) ?>" alt="">
                        <div style="min-width: 0;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                <span class="dll-clan-tag">[<?= e((string) $c['tag']) ?>]</span>
                                <strong><?= e((string) $c['name']) ?></strong>
                                <span class="dll-pill"><?= e(__('clans.policy_' . (string) $c['join_policy'])) ?></span>
                            </div>
                            <?php if (!empty($c['description'])): ?>
                                <div class="dll-muted" style="font-size: 0.84rem; margin-top: 3px;"><?= e((string) $c['description']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align: right; flex-shrink: 0;">
                        <div style="color: var(--accent); font-weight: 800;"><?= e(__('clans.total_points', ['pts' => number_format((float) $c['total_points'], 2)])) ?></div>
                        <small class="dll-muted"><?= e(__('clans.members_count', ['count' => (int) $c['member_count']])) ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const inp = document.getElementById('dll-clans-live-search');
    const items = Array.from(document.querySelectorAll('[data-clan-item]'));
    if (!inp || !items.length) return;
    const filter = () => {
        const q = inp.value.trim().toLowerCase();
        items.forEach((el) => {
            const hay = el.getAttribute('data-clan-item') || '';
            el.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
        });
    };
    inp.addEventListener('input', filter);
    if (inp.value.trim()) filter();
})();
</script>
