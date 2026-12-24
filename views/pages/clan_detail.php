<?php
declare(strict_types=1);
$slug = (string) $clan['slug'];
$actionUrl = url('clans/' . rawurlencode($slug) . '/action');
$vm = $clan['viewer_membership'] ?? null;
$canManage = !empty($clan['can_manage']);
$isOwner = !empty($clan['is_owner']);
$isDemo = !empty($isDemo);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('clans?demo=1')) ?>">← <?= e(__('nav.clans')) ?></a>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<section class="dll-card dll-hero" style="border-top: 4px solid <?= e((string) ($clan['accent_color'] ?? '#6366f1')) ?>;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px;">
        <div style="display: flex; align-items: center; gap: 16px;">
            <img class="dll-avatar-lg" style="width: 78px; height: 78px;" src="<?= e((string) $clan['avatar_resolved']) ?>" alt="">
            <div>
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                    <span class="dll-clan-tag" style="font-size: 0.95rem;">[<?= e((string) $clan['tag']) ?>]</span>
                    <h1 style="margin: 0; font-size: 1.8rem;"><?= e((string) $clan['name']) ?></h1>
                </div>
                <p class="dll-muted" style="margin: 6px 0 0;">
                    <?= e(__('clans.members_count', ['count' => (int) $clan['member_count']])) ?> ·
                    <strong style="color: var(--accent);"><?= e(__('clans.total_points', ['pts' => number_format((float) $clan['total_points'], 2)])) ?></strong> ·
                    <?= e(__('clans.policy_' . (string) $clan['join_policy'])) ?>
                </p>
                <?php if (!empty($clan['description'])): ?>
                    <p class="dll-muted" style="margin: 8px 0 0; max-width: 66ch;"><?= e((string) $clan['description']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$isDemo && !empty($isLoggedIn)): ?>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <?php if ($vm === null): ?>
                    <?php if ($clan['join_policy'] !== 'invite_only'): ?>
                        <form method="post" action="<?= e($actionUrl) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="act" value="join">
                            <button type="submit" class="dll-btn dll-btn-primary">
                                <?= e($clan['join_policy'] === 'open' ? __('clans.join_btn') : __('clans.apply_btn')) ?>
                            </button>
                        </form>
                    <?php endif; ?>
                <?php elseif ($vm['status'] === 'pending_invite'): ?>
                    <form method="post" action="<?= e($actionUrl) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="act" value="accept_invite">
                        <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('clans.accept_invite')) ?></button>
                    </form>
                    <form method="post" action="<?= e($actionUrl) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="act" value="decline_invite">
                        <button type="submit" class="dll-btn"><?= e(__('clans.decline_invite')) ?></button>
                    </form>
                <?php elseif ($vm['status'] === 'pending_application'): ?>
                    <span class="dll-pill is-warn"><?= e(__('submit.status_pending')) ?></span>
                <?php else: ?>
                    <?php if (!empty($vm['is_primary'])): ?>
                        <span class="dll-pill is-success"><?= icon('star', 12) ?> <?= e(__('clans.primary_badge')) ?></span>
                    <?php else: ?>
                        <form method="post" action="<?= e($actionUrl) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="act" value="set_primary">
                            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('clans.set_primary_btn')) ?></button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$isOwner): ?>
                        <form method="post" action="<?= e($actionUrl) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="act" value="leave">
                            <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.leave_btn')) ?></button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="<?= $canManage ? 'dll-detail-columns' : '' ?>">
    <!-- Active Roster -->
    <section class="dll-card">
        <h2 style="margin-top: 0;"><?= e(__('clans.members_count', ['count' => (int) $clan['member_count']])) ?></h2>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr>
                        <th><?= e(__('stats.col_player')) ?></th>
                        <th>Role</th>
                        <th><?= e(__('stats.col_points')) ?></th>
                        <?php if ($canManage): ?><th></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ((array) ($clan['members'] ?? []) as $m): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 9px;">
                                    <img class="dll-avatar-sm" src="<?= e((string) $m['avatar_resolved']) ?>" alt="">
                                    <span><?= e((string) ($m['flag'] ?? '')) ?></span>
                                    <a href="<?= e(url('players/' . (int) $m['user_id'] . ($isDemo ? '?demo=1' : ''))) ?>" style="font-weight: 700;">
                                        <?= e((string) $m['display_name']) ?>
                                    </a>
                                </div>
                            </td>
                            <td><span class="dll-pill"><?= e(__('clans.role_' . (string) $m['role'])) ?></span></td>
                            <td style="color: var(--accent); font-weight: 800;"><?= e(number_format((float) $m['points'], 2)) ?></td>
                            <?php if ($canManage): ?>
                                <td style="text-align: right;">
                                    <?php if ($m['role'] !== 'owner'): ?>
                                        <div style="display: inline-flex; gap: 5px;">
                                            <?php if ($isOwner): ?>
                                                <form method="post" action="<?= e($actionUrl) ?>">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="act" value="<?= $m['role'] === 'officer' ? 'demote' : 'promote' ?>">
                                                    <input type="hidden" name="target_user_id" value="<?= (int) $m['user_id'] ?>">
                                                    <button type="submit" class="dll-btn dll-btn-sm"><?= e($m['role'] === 'officer' ? __('clans.demote') : __('clans.promote')) ?></button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= e($actionUrl) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="act" value="kick">
                                                <input type="hidden" name="target_user_id" value="<?= (int) $m['user_id'] ?>">
                                                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.kick')) ?></button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Owner / Officer Management Panel -->
    <?php if ($canManage): ?>
        <section class="dll-card" style="align-self: start;">
            <h2 style="margin-top: 0;"><?= icon('settings', 18) ?> <?= e(__('clans.manage_title')) ?></h2>

            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 18px;">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="update_settings">
                <input type="text" name="banner_url" class="dll-input" value="<?= e((string) ($clan['banner_url'] ?? '')) ?>" placeholder="Clan Banner URL (https://...)">
                <input type="text" name="banner_animated_url" class="dll-input" value="<?= e((string) ($clan['banner_animated_url'] ?? '')) ?>" placeholder="Animated Hover Banner URL (GIF/MP4)">
                <textarea name="announcement" rows="2" class="dll-input" placeholder="<?= e(__('clans.announcement_title')) ?>"><?= e((string) ($clan['announcement'] ?? '')) ?></textarea>
                <select name="join_policy" class="dll-select">
                    <option value="open" <?= $clan['join_policy'] === 'open' ? 'selected' : '' ?>><?= e(__('clans.policy_open')) ?></option>
                    <option value="application" <?= $clan['join_policy'] === 'application' ? 'selected' : '' ?>><?= e(__('clans.policy_application')) ?></option>
                    <option value="invite_only" <?= $clan['join_policy'] === 'invite_only' ? 'selected' : '' ?>><?= e(__('clans.policy_invite_only')) ?></option>
                </select>
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('common.save')) ?></button>
            </form>

            <?php if ($isOwner): ?>
                <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="act" value="transfer_ownership">
                    <select name="target_user_id" class="dll-select" required>
                        <option value=""><?= e(__('clans.transfer_select')) ?></option>
                        <?php foreach ((array) ($clan['members'] ?? []) as $mem): ?>
                            <?php if ($mem['role'] !== 'owner'): ?>
                                <option value="<?= (int) $mem['user_id'] ?>"><?= e((string) $mem['display_name']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.transfer_btn')) ?></button>
                </form>

                <form method="post" action="<?= e($actionUrl) ?>" style="margin-bottom: 18px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="act" value="delete_clan">
                    <button type="submit" class="dll-btn dll-btn-sm" style="color: var(--danger); border-color: rgba(239,68,68,0.4);">
                        <?= e(__('clans.delete_clan_btn')) ?>
                    </button>
                </form>
            <?php endif; ?>

            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 18px;">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="invite">
                <div class="dll-field">
                    <label for="inv-user"><?= e(__('clans.invite_btn')) ?></label>
                    <input id="inv-user" type="text" name="username" class="dll-input" required placeholder="<?= e(__('clans.invite_placeholder')) ?>">
                </div>
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('clans.invite_btn')) ?></button>
            </form>

            <h3 style="margin: 0 0 10px;"><?= e(__('clans.applications_title')) ?> (<?= count($clan['pending_applications'] ?? []) ?>)</h3>
            <?php if (empty($clan['pending_applications'])): ?>
                <p class="dll-muted" style="font-size: 0.86rem;">—</p>
            <?php else: ?>
                <ul class="dll-kv-list">
                    <?php foreach ($clan['pending_applications'] as $app): ?>
                        <li class="dll-kv-item">
                            <span><strong><?= e((string) $app['display_name']) ?></strong> (@<?= e((string) $app['username']) ?>)</span>
                            <div style="display: flex; gap: 5px;">
                                <form method="post" action="<?= e($actionUrl) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="act" value="approve">
                                    <input type="hidden" name="target_user_id" value="<?= (int) $app['user_id'] ?>">
                                    <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('clans.approve')) ?></button>
                                </form>
                                <form method="post" action="<?= e($actionUrl) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="act" value="reject">
                                    <input type="hidden" name="target_user_id" value="<?= (int) $app['user_id'] ?>">
                                    <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('clans.reject')) ?></button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
