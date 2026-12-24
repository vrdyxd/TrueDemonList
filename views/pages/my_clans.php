<?php
declare(strict_types=1);
$clans = (array) ($clans ?? []);
$invites = (array) ($invites ?? []);
$applications = (array) ($applications ?? []);
$hasClans = $clans !== [];
?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1><?= icon('shield', 24) ?> <?= e(__('nav.my_clans')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('clans.my_clans_subtitle')) ?></p>
    </div>
    <a class="dll-btn" href="<?= e(nav_url('clans')) ?>">
        <?= icon('list', 15) ?><span><?= e(__('clans.browse_all')) ?></span>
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

<?php if ($hasClans): ?>
    <section class="dll-card" style="margin-bottom: 18px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px;">
            <h2 style="margin: 0;"><?= e(__('clans.your_clans_heading')) ?> (<?= count($clans) ?>)</h2>
            <button type="button" id="dll-toggle-create-clan" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= icon('plus', 14) ?><span><?= e(__('clans.create_title')) ?></span>
            </button>
        </div>

        <div class="dll-grid" style="gap: 12px;">
            <?php foreach ($clans as $c): ?>
                <div class="dll-card" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; padding: 16px; border-left: 4px solid <?= e((string) ($c['accent_color'] ?? '#6366f1')) ?>;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <img class="dll-avatar-sm" style="width: 44px; height: 44px;" src="<?= e((string) $c['avatar_resolved']) ?>" alt="">
                        <div style="min-width: 0;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                <span class="dll-clan-tag">[<?= e((string) $c['tag']) ?>]</span>
                                <a href="<?= e((string) $c['url']) ?>" style="font-weight: 800; color: var(--text);"><?= e((string) $c['name']) ?></a>
                                <span class="dll-pill"><?= e(strtoupper((string) $c['role'])) ?></span>
                                <?php if (!empty($c['is_primary'])): ?>
                                    <span class="dll-pill is-success"><?= e(__('clans.primary_badge')) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dll-muted" style="font-size: 0.84rem; margin-top: 3px;">
                                <?= e(__('clans.total_points', ['pts' => number_format((float) $c['total_points'], 2)])) ?> ·
                                <?= e(__('clans.members_count', ['count' => (int) $c['member_count']])) ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <?php if (empty($c['is_primary'])): ?>
                            <form method="post" action="<?= e(url('clans/' . rawurlencode((string) $c['slug']) . '/action')) ?>" style="margin: 0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="act" value="set_primary">
                                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.set_primary_btn')) ?></button>
                            </form>
                        <?php endif; ?>
                        <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e((string) $c['url']) ?>"><?= e(__('clans.open_clan')) ?> →</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($applications !== []): ?>
    <section class="dll-card" style="margin-bottom: 18px;">
        <h3 style="margin: 0 0 10px;"><?= icon('clock', 16) ?> <?= e(__('clans.pending_apps_title')) ?></h3>
        <ul class="dll-kv-list" style="margin: 0;">
            <?php foreach ($applications as $app): ?>
                <li class="dll-kv-item">
                    <span>
                        <span class="dll-clan-tag">[<?= e((string) $app['tag']) ?>]</span>
                        <a href="<?= e(url('clans/' . rawurlencode((string) $app['slug']))) ?>" style="font-weight: 700;"><?= e((string) $app['name']) ?></a>
                    </span>
                    <span class="dll-pill is-warn"><?= e(__('submit.status_pending')) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<!-- If user is NOT in any clan, prominently offer to create one right here -->
<section class="dll-card" id="dll-create-clan-panel" style="<?= $hasClans ? 'display: none;' : '' ?> max-width: 680px;">
    <?php if (!$hasClans): ?>
        <div class="dll-alert" style="margin-bottom: 16px; border: 1px solid var(--card-border); background: var(--input-bg);">
            <strong><?= e(__('clans.no_clan_yet_title')) ?></strong>
            <div class="dll-muted" style="font-size: 0.88rem; margin-top: 4px;"><?= e(__('clans.no_clan_yet_desc')) ?></div>
        </div>
    <?php endif; ?>

    <h2 style="margin-top: 0;">+ <?= e(__('clans.create_title')) ?></h2>
    <form method="post" action="<?= e(url('clans/create')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>
        <div class="dll-field">
            <label for="cl-name"><?= e(__('clans.name_label')) ?></label>
            <input id="cl-name" type="text" name="name" class="dll-input" required minlength="2" maxlength="80">
        </div>
        <div class="dll-grid dll-grid-2">
            <div class="dll-field">
                <label for="cl-tag"><?= e(__('clans.tag_label')) ?></label>
                <input id="cl-tag" type="text" name="tag" class="dll-input" required minlength="2" maxlength="10" placeholder="DLL" style="text-transform: uppercase;">
            </div>
            <div class="dll-field">
                <label for="cl-color"><?= e(__('clans.color_label')) ?></label>
                <input id="cl-color" type="color" name="accent_color" value="#6366f1" style="height: 40px; width: 100%; border-radius: 8px; border: 1px solid var(--input-border); background: transparent;">
            </div>
        </div>
        <div class="dll-field">
            <label for="cl-pol"><?= e(__('clans.policy_label')) ?></label>
            <select id="cl-pol" name="join_policy" class="dll-select">
                <option value="open"><?= e(__('clans.policy_open')) ?></option>
                <option value="application" selected><?= e(__('clans.policy_application')) ?></option>
                <option value="invite_only"><?= e(__('clans.policy_invite_only')) ?></option>
            </select>
        </div>
        <div class="dll-field">
            <label for="cl-av"><?= e(__('clans.avatar_label')) ?></label>
            <input id="cl-av" type="url" name="avatar_url" class="dll-input" placeholder="https://...">
        </div>
        <div class="dll-field">
            <label for="cl-desc"><?= e(__('clans.desc_label')) ?></label>
            <textarea id="cl-desc" name="description" rows="3" maxlength="1000" class="dll-input"></textarea>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('clans.create_btn')) ?></button>
            <a class="dll-btn" href="<?= e(nav_url('clans')) ?>"><?= e(__('clans.browse_all')) ?></a>
        </div>
    </form>
</section>

<?php if ($hasClans): ?>
<script>
(() => {
    const btn = document.getElementById('dll-toggle-create-clan');
    const panel = document.getElementById('dll-create-clan-panel');
    if (btn && panel) {
        btn.addEventListener('click', () => {
            const visible = panel.style.display !== 'none';
            panel.style.display = visible ? 'none' : 'block';
            if (!visible) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }
})();
</script>
<?php endif; ?>
