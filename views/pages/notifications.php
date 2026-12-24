<?php
declare(strict_types=1);
$items = (array) ($feed['items'] ?? []);
$unreadCount = (int) ($feed['unread_count'] ?? 0);
$unreadOnly = !empty($unreadOnly);
?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1 style="margin: 0 0 6px;"><?= icon('bell', 24) ?> <?= e(__('notifications.title')) ?></h1>
        <p class="dll-muted" style="margin: 0;"><?= e(__('notifications.subtitle')) ?></p>
    </div>
    <?php if (!empty($user) && $unreadCount > 0): ?>
        <form method="post" action="<?= e(url('api/notifications/read-all')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('notifications.mark_all_read')) ?> (<?= $unreadCount ?>)</button>
        </form>
    <?php endif; ?>
</section>

<?php if (empty($user)): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('notifications.login_prompt')) ?></p>
        <a class="dll-btn dll-btn-primary" href="<?= e(url('login?next=' . rawurlencode(url('notifications')))) ?>"><?= e(__('nav.login')) ?></a>
    </section>
<?php else: ?>
    <div class="dll-tabs">
        <a class="dll-tab-btn <?= !$unreadOnly ? 'is-active' : '' ?>" href="<?= e(url('notifications')) ?>"><?= e(__('notifications.filter_all')) ?></a>
        <a class="dll-tab-btn <?= $unreadOnly ? 'is-active' : '' ?>" href="<?= e(url('notifications?filter=unread')) ?>"><?= e(__('notifications.filter_unread')) ?> (<?= $unreadCount ?>)</a>
    </div>

    <section class="dll-card">
        <?php if ($items === []): ?>
            <p class="dll-muted" style="text-align: center; margin: 18px 0;"><?= e(__('notifications.empty')) ?></p>
        <?php else: ?>
            <ul class="dll-kv-list" style="margin: 0;">
                <?php foreach ($items as $n): ?>
                    <?php
                    $isUnread = empty($n['is_read']);
                    $href = !empty($n['link_url'])
                        ? (str_starts_with((string) $n['link_url'], 'http') || str_starts_with((string) $n['link_url'], '/')
                            ? (string) $n['link_url']
                            : url((string) $n['link_url']))
                        : null;
                    ?>
                    <li class="dll-kv-item" style="<?= $isUnread ? 'border-left: 4px solid var(--accent);' : '' ?>">
                        <div style="min-width: 0;">
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                <?php if ($href !== null): ?>
                                    <a href="<?= e($href) ?>" style="font-weight: 700;"><?= e((string) $n['title']) ?></a>
                                <?php else: ?>
                                    <strong><?= e((string) $n['title']) ?></strong>
                                <?php endif; ?>
                                <?php if (!empty($n['discord_dm_sent'])): ?>
                                    <span class="dll-pill is-success"><?= e(__('notifications.discord_sent')) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($n['body'])): ?>
                                <div class="dll-muted" style="font-size: 0.85rem; margin-top: 3px;"><?= e((string) $n['body']) ?></div>
                            <?php endif; ?>
                            <small class="dll-muted"><?= e((string) $n['created_at']) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>
