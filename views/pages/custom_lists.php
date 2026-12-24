<?php
declare(strict_types=1);
$lists = (array) ($lists ?? []);
$myLists = (array) ($myLists ?? []);
$isDemo = !empty($isDemo);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('lists?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero">
    <h1><?= e(__('custom_lists.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('custom_lists.subtitle')) ?></p>
</section>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<div class="dll-detail-columns">
    <section class="dll-card">
        <form method="get" action="<?= e(url('lists')) ?>" style="display: flex; gap: 8px; margin-bottom: 16px;">
            <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
            <input type="search" name="q" class="dll-input" value="<?= e((string) ($searchQuery ?? '')) ?>" placeholder="<?= e(__('custom_lists.search_placeholder')) ?>">
            <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('filters.apply_filters')) ?></button>
        </form>

        <?php if ($myLists !== []): ?>
            <h3 style="margin: 0 0 10px;"><?= e(__('custom_lists.my_lists_title')) ?></h3>
            <ul class="dll-kv-list" style="margin: 0 0 20px;">
                <?php foreach ($myLists as $ml): ?>
                    <li class="dll-kv-item">
                        <a href="<?= e((string) $ml['url']) ?>" style="font-weight: 700;"><?= e((string) $ml['title']) ?></a>
                        <div style="display: flex; gap: 6px; align-items: center;">
                            <span class="dll-pill"><?= e(strtoupper((string) $ml['visibility'])) ?></span>
                            <span class="dll-pill"><?= (int) $ml['levels_count'] ?> levels</span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($lists === []): ?>
            <div class="dll-empty-state">
                <p class="dll-muted"><?= e(__('custom_lists.empty')) ?></p>
                <?php if (!$isDemo): ?>
                    <a class="dll-btn dll-btn-primary" href="<?= e(url('lists?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('custom_lists.try_demo_btn')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dll-grid" style="gap: 12px;">
                <?php foreach ($lists as $cl): ?>
                    <a class="dll-card" href="<?= e((string) $cl['url']) ?>" style="display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 16px; color: var(--text);">
                        <div>
                            <strong style="font-size: 1.05rem;"><?= e((string) $cl['title']) ?></strong>
                            <div class="dll-muted" style="font-size: 0.84rem; margin-top: 2px;">
                                <?= e(__('custom_lists.by_owner', ['owner' => (string) $cl['owner_name']])) ?>
                            </div>
                            <?php if (!empty($cl['description'])): ?>
                                <div class="dll-muted" style="font-size: 0.84rem; margin-top: 4px;"><?= e((string) $cl['description']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div style="text-align: right; flex-shrink: 0;">
                            <span class="dll-pill"><?= (int) $cl['levels_count'] ?> levels</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="dll-card" style="align-self: start;">
        <h2 style="margin-top: 0;">+ <?= e(__('custom_lists.create_title')) ?></h2>
        <p class="dll-notice" style="margin: 0 0 14px;"><?= e(__('custom_lists.no_points_notice')) ?></p>

        <?php if (empty($user)): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('login?next=' . rawurlencode(url('lists')))) ?>"><?= e(__('nav.login')) ?></a>
        <?php else: ?>
            <form method="post" action="<?= e(url('lists/create')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <div class="dll-field">
                    <label for="clst-title"><?= e(__('custom_lists.title_label')) ?></label>
                    <input id="clst-title" type="text" name="title" class="dll-input" required minlength="2" maxlength="120">
                </div>
                <div class="dll-field">
                    <label for="clst-vis"><?= e(__('custom_lists.visibility_label')) ?></label>
                    <select id="clst-vis" name="visibility" class="dll-select">
                        <option value="public"><?= e(__('custom_lists.vis_public')) ?></option>
                        <option value="unlisted"><?= e(__('custom_lists.vis_unlisted')) ?></option>
                    </select>
                </div>
                <div class="dll-field">
                    <label for="clst-desc"><?= e(__('custom_lists.desc_label')) ?></label>
                    <textarea id="clst-desc" name="description" rows="3" maxlength="1000" class="dll-input"></textarea>
                </div>
                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('custom_lists.create_btn')) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
