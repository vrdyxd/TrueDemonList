<?php
declare(strict_types=1);

$section = (string) ($section ?? 'submissions');
$counts = (array) ($data['counts'] ?? []);
$canEdit = !empty($canEdit);
$isOwner = !empty($isOwner);
$actionUrl = url('admin/action');
?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <span class="dll-badge"><?= e(strtoupper((string) ($user['role'] ?? 'staff'))) ?></span>
        <h1 style="margin: 10px 0 4px;"><?= icon('settings', 24) ?> <?= e(__('admin.title')) ?></h1>
    </div>
    <?php if ($canEdit): ?>
        <div style="display: flex; flex-wrap: wrap; gap: 8px; align-items: center;">
            <button type="button" id="dll-chunk-sync-btn" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= icon('refresh', 14) ?> <?= e(__('admin.sync_points_btn')) ?>
            </button>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('admin/export?format=json')) ?>"><?= icon('download', 14) ?> JSON</a>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('admin/export?format=csv')) ?>"><?= icon('download', 14) ?> CSV</a>
            <form method="post" action="<?= e($actionUrl) ?>" style="margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="<?= e($section) ?>">
                <input type="hidden" name="act" value="clear_cache">
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('admin.clear_cache_btn')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</section>

<!-- Chunked AJAX Points Sync Progress (item 6.1) -->
<div id="dll-sync-progress-wrap" class="dll-card" style="display: none; margin-bottom: 16px; padding: 14px;">
    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 6px;">
        <strong id="dll-sync-status">Syncing...</strong>
        <span id="dll-sync-pct">0%</span>
    </div>
    <div class="dll-sync-bar"><div id="dll-sync-fill" style="width: 0%;"></div></div>
</div>

<?php if (!empty($error)): ?><div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div><?php endif; ?>
<?php if (!empty($success)): ?><div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div><?php endif; ?>
<?php if (!empty($newPlainToken)): ?>
    <div class="dll-alert dll-alert-success">
        <div><?= e(__('admin.copy_token_warning')) ?></div>
        <code style="display: inline-block; margin-top: 6px; user-select: all;"><?= e((string) $newPlainToken) ?></code>
    </div>
<?php endif; ?>
<?php if (!empty($newResetLink)): ?>
    <div class="dll-alert dll-alert-success">
        <div>One-time Password Reset Link (valid 30 min):</div>
        <code style="display: inline-block; margin-top: 6px; user-select: all;"><?= e((string) $newResetLink) ?></code>
    </div>
<?php endif; ?>

<!-- Section Navigation Tabs -->
<div class="dll-tabs">
    <a class="dll-tab-btn <?= $section === 'submissions' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=submissions')) ?>"><?= icon('inbox', 15) ?> <?= e(__('admin.sec_submissions')) ?> (<?= (int) ($counts['pending_submissions'] ?? 0) ?>)</a>
    <?php if ($canEdit): ?>
        <a class="dll-tab-btn <?= $section === 'records' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=records')) ?>"><?= icon('check', 15) ?> <?= e(__('admin.sec_records')) ?></a>
        <a class="dll-tab-btn <?= $section === 'levels' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=levels')) ?>"><?= icon('list', 15) ?> <?= e(__('admin.sec_levels')) ?> (<?= (int) ($counts['levels'] ?? 0) ?>)</a>
        <a class="dll-tab-btn <?= $section === 'pending' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=pending')) ?>"><?= icon('clock', 15) ?> <?= e(__('nav.pending_list')) ?></a>
        <a class="dll-tab-btn <?= $section === 'upcoming' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=upcoming')) ?>"><?= icon('flame', 15) ?> <?= e(__('nav.upcoming')) ?></a>
        <a class="dll-tab-btn <?= $section === 'tags' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=tags')) ?>"><?= icon('tag', 15) ?> <?= e(__('admin.sec_tags')) ?></a>
        <a class="dll-tab-btn <?= $section === 'achievements' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=achievements')) ?>"><?= icon('trophy', 15) ?> <?= e(__('admin.sec_achievements')) ?> (<?= (int) ($counts['achievements'] ?? 0) ?>)</a>
        <a class="dll-tab-btn <?= $section === 'clans' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=clans')) ?>"><?= icon('shield', 15) ?> <?= e(__('admin.sec_clans')) ?> (<?= (int) ($counts['clans'] ?? 0) ?>)</a>
        <a class="dll-tab-btn <?= $section === 'packs' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=packs')) ?>"><?= icon('package', 15) ?> <?= e(__('admin.sec_packs')) ?> (<?= (int) ($counts['packs'] ?? 0) ?>)</a>
        <a class="dll-tab-btn <?= $section === 'users' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=users')) ?>"><?= icon('users', 15) ?> <?= e(__('admin.sec_users')) ?> (<?= (int) ($counts['users'] ?? 0) ?>)</a>
        <a class="dll-tab-btn <?= $section === 'staff_activity' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=staff_activity')) ?>"><?= icon('chart', 15) ?> <?= e(__('admin.sec_staff_activity')) ?></a>
    <?php endif; ?>
    <?php if ($isOwner): ?>
        <a class="dll-tab-btn <?= $section === 'platform' ? 'is-active' : '' ?>" href="<?= e(url('admin?section=platform')) ?>"><?= icon('bot', 15) ?> <?= e(__('admin.sec_platform')) ?></a>
    <?php endif; ?>
</div>

<?php if ($section === 'submissions'): ?>
    <section class="dll-card">
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr><th>ID</th><th>Level / Player</th><th>Progress / Proof</th><th>Status</th><th>Review</th></tr>
                </thead>
                <tbody>
                    <?php foreach ((array) ($data['submissions'] ?? []) as $sub): ?>
                        <tr>
                            <td>#<?= (int) $sub['id'] ?></td>
                            <td>
                                <strong><?= e((string) $sub['demon_name']) ?></strong>
                                <div class="dll-muted" style="font-size: 0.8rem;"><?= e((string) ($sub['player_name'] ?: $sub['submitter_username'] ?: '—')) ?> (<?= e((string) $sub['type']) ?>)</div>
                                <?php if (!empty($sub['is_duplicate_video'])): ?>
                                    <span class="dll-pill is-warn"><?= icon('alert', 12) ?> Duplicate Video</span>
                                <?php endif; ?>
                                <?php if (!empty($sub['anomaly_warning'])): ?>
                                    <span class="dll-pill is-warn" style="border-color: var(--warning);"><?= icon('alert', 12) ?> <?= e((string) $sub['anomaly_warning']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($sub['claimed_by_user_id'])): ?>
                                    <span class="dll-pill">Claimed #<?= (int) $sub['claimed_by_user_id'] ?></span>
                                <?php endif; ?>
                                <?php if (!empty($sub['notes'])): ?>
                                    <div class="dll-muted" style="font-size: 0.78rem; margin-top: 3px;"><?= e((string) $sub['notes']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($sub['payload_json'])): ?>
                                    <?php $pj = json_decode((string) $sub['payload_json'], true); ?>
                                    <?php if (is_array($pj)): ?>
                                        <div class="dll-muted" style="font-size: 0.74rem; margin-top: 2px;">
                                            <?php foreach ($pj as $pk => $pv): ?>
                                                <?php if (is_scalar($pv) && (string) $pv !== ''): ?>
                                                    <span class="dll-pill" style="font-size: 0.68rem; margin-right: 4px;"><?= e((string) $pk) ?>: <?= e((string) $pv) ?></span>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($sub['progress'])): ?><strong><?= (int) $sub['progress'] ?>%</strong> · <?php endif; ?>
                                <?php if (!empty($sub['video_url'])): ?>
                                    <a href="<?= e((string) $sub['video_url']) ?>" target="_blank" rel="noopener noreferrer">Video <?= icon('external', 12) ?></a>
                                <?php endif; ?>
                                <?php if (!empty($sub['raw_footage_url'])): ?>
                                    · <a href="<?= e((string) $sub['raw_footage_url']) ?>" target="_blank" rel="noopener noreferrer">Raw <?= icon('external', 12) ?></a>
                                <?php endif; ?>
                            </td>
                            <td><span class="dll-pill <?= $sub['status'] === 'approved' ? 'is-success' : ($sub['status'] === 'pending' ? 'is-warn' : '') ?>"><?= e((string) $sub['status']) ?></span></td>
                            <td>
                                <?php if ($sub['status'] === 'pending'): ?>
                                    <form method="post" action="<?= e($actionUrl) ?>" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="section" value="submissions">
                                        <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
                                        <input type="text" name="review_note" class="dll-input" style="width: 140px; padding: 5px 8px;" placeholder="Note / reject reason" list="dll-reject-presets">
                                        <button type="submit" name="act" value="claim_submission" class="dll-btn dll-btn-sm" title="Claim"><?= icon('lock', 13) ?></button>
                                        <button type="submit" name="act" value="approve_submission" class="dll-btn dll-btn-primary dll-btn-sm" title="Approve"><?= icon('check', 13) ?></button>
                                        <button type="submit" name="act" value="reject_submission" class="dll-btn dll-btn-sm" title="Reject"><?= icon('x', 13) ?></button>
                                    </form>
                                <?php else: ?>
                                    <span class="dll-muted"><?= e((string) ($sub['review_note'] ?? '—')) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <datalist id="dll-reject-presets">
            <option value="Missing raw footage">
            <option value="No audible clicks">
            <option value="Below list % requirement">
            <option value="Disallowed mod / cheat indicator">
            <option value="Duplicate submission">
        </datalist>
    </section>

    <?php $staffApps = (array) ($data['staff_applications'] ?? []); ?>
    <section class="dll-card" style="margin-top: 18px;">
        <h2 style="margin-top: 0;"><?= icon('users', 18) ?> <?= e(__('apply.admin_heading')) ?> (<?= count($staffApps) ?>)</h2>
        <?php if ($staffApps === []): ?>
            <p class="dll-muted" style="margin: 0;"><?= e(__('apply.no_apps')) ?></p>
        <?php else: ?>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr><th>ID</th><th>Applicant / Role</th><th>Contacts &amp; Details</th><th>Status</th><th>Review</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staffApps as $app): ?>
                            <tr>
                                <td>#<?= (int) $app['id'] ?></td>
                                <td>
                                    <strong><?= e((string) $app['username']) ?></strong>
                                    <div><span class="dll-badge"><?= e((string) $app['role_applied']) ?></span></div>
                                    <?php if (!empty($app['age_timezone'])): ?>
                                        <div class="dll-muted" style="font-size: 0.78rem;"><?= e((string) $app['age_timezone']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width: 340px;">
                                    <div style="font-size: 0.82rem;">
                                        <strong>Discord:</strong> <?= e((string) $app['discord_handle']) ?>
                                        <?php if (!empty($app['telegram_handle'])): ?> · <strong>TG:</strong> <?= e((string) $app['telegram_handle']) ?><?php endif; ?>
                                        <?php if (!empty($app['hardest_demon'])): ?> · <strong>Hardest:</strong> <?= e((string) $app['hardest_demon']) ?><?php endif; ?>
                                    </div>
                                    <?php
                                    $ansMap = !empty($app['answers_json']) ? json_decode((string) $app['answers_json'], true) : null;
                                    if (is_array($ansMap) && $ansMap !== []):
                                        foreach ($ansMap as $aKey => $aVal):
                                            if (!is_scalar($aVal) || trim((string) $aVal) === '') continue;
                                    ?>
                                        <div class="dll-muted" style="font-size: 0.78rem; margin-top: 3px;">
                                            <strong><?= e(ucfirst(str_replace('_', ' ', (string) $aKey))) ?>:</strong> <?= e((string) $aVal) ?>
                                        </div>
                                    <?php
                                        endforeach;
                                    else:
                                    ?>
                                        <div class="dll-muted" style="font-size: 0.78rem; margin-top: 4px;"><strong>Exp:</strong> <?= e((string) $app['experience']) ?></div>
                                        <div class="dll-muted" style="font-size: 0.78rem; margin-top: 2px;"><strong>Why:</strong> <?= e((string) $app['motivation']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="dll-pill <?= $app['status'] === 'approved' ? 'is-success' : ($app['status'] === 'pending' ? 'is-warn' : '') ?>"><?= e((string) $app['status']) ?></span></td>
                                <td>
                                    <?php if ($app['status'] === 'pending'): ?>
                                        <form method="post" action="<?= e($actionUrl) ?>" style="display: flex; flex-wrap: wrap; gap: 5px; align-items: center;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="section" value="submissions">
                                            <input type="hidden" name="app_id" value="<?= (int) $app['id'] ?>">
                                            <input type="text" name="review_note" class="dll-input" style="width: 130px; padding: 5px 8px;" placeholder="Note">
                                            <button type="submit" name="act" value="approve_staff_app" class="dll-btn dll-btn-primary dll-btn-sm"><?= icon('check', 13) ?></button>
                                            <button type="submit" name="act" value="reject_staff_app" class="dll-btn dll-btn-sm"><?= icon('x', 13) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="dll-muted"><?= e((string) ($app['review_note'] ?? '—')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($section === 'records'): ?>
    <div class="dll-detail-columns">
        <section class="dll-card">
            <form method="get" action="<?= e(url('admin')) ?>" style="display: flex; gap: 8px; margin-bottom: 14px;">
                <input type="hidden" name="section" value="records">
                <input type="search" name="q" class="dll-input" value="<?= e((string) ($userQuery ?? '')) ?>" placeholder="Search completions by player or level...">
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm">Search</button>
            </form>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead><tr><th>Level</th><th>Player</th><th>Edit</th></tr></thead>
                    <tbody>
                        <?php foreach ((array) ($data['records'] ?? []) as $rec): ?>
                            <tr>
                                <td><strong>#<?= (int) $rec['demon_position'] ?></strong> <?= e((string) $rec['demon_name']) ?></td>
                                <td>
                                    <?= e((string) $rec['player_name']) ?>
                                    <?php if (!empty($rec['linked_username'])): ?>
                                        <span class="dll-pill is-success">@<?= e((string) $rec['linked_username']) ?></span>
                                    <?php else: ?>
                                        <span class="dll-pill is-warn">Unlinked</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" action="<?= e($actionUrl) ?>" style="display: flex; gap: 5px; flex-wrap: wrap;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="section" value="records">
                                        <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                                        <input type="number" name="progress" min="1" max="100" value="<?= (int) $rec['progress'] ?>" class="dll-input" style="width: 68px; padding: 4px 6px;">
                                        <input type="url" name="video_url" value="<?= e((string) $rec['video_url']) ?>" class="dll-input" style="width: 170px; padding: 4px 6px;">
                                        <button type="submit" name="act" value="update_record" class="dll-btn dll-btn-primary dll-btn-sm">Save</button>
                                        <button type="submit" name="act" value="delete_record" class="dll-btn dll-btn-sm" style="color: var(--danger);"><?= icon('x', 13) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="dll-form-stack" style="align-self: start;">
            <!-- Add Record for Unregistered / Any Player (item #2) -->
            <section class="dll-card">
                <h3 style="margin-top: 0;"><?= icon('plus', 16) ?> <?= e(__('admin.add_record_title')) ?></h3>
                <p class="dll-muted" style="font-size: 0.84rem; margin-top: 0;"><?= e(__('admin.add_record_desc')) ?></p>
                <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="records">
                    <input type="hidden" name="act" value="add_record">

                    <div class="dll-field">
                        <label><?= e(__('submit.level_label')) ?></label>
                        <select name="demon_id" class="dll-select" required>
                            <option value=""><?= e(__('submit.select_level')) ?></option>
                            <?php foreach ((array) ($data['all_levels'] ?? []) as $lv): ?>
                                <option value="<?= (int) $lv['id'] ?>">#<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="dll-grid dll-grid-2">
                        <div class="dll-field">
                            <label><?= e(__('admin.add_record_player')) ?></label>
                            <input type="text" name="player_name" class="dll-input" required maxlength="120" placeholder="e.g. Zoink">
                        </div>
                        <div class="dll-field">
                            <label><?= e(__('submit.progress_label')) ?></label>
                            <input type="number" name="progress" min="1" max="100" value="100" class="dll-input" required>
                        </div>
                    </div>

                    <div class="dll-field">
                        <label><?= e(__('submit.video_url')) ?></label>
                        <input type="url" name="video_url" class="dll-input" required placeholder="https://youtube.com/watch?v=...">
                    </div>

                    <div class="dll-field">
                        <label><?= e(__('submit.raw_footage_url')) ?></label>
                        <input type="url" name="raw_footage_url" class="dll-input" placeholder="https://drive.google.com/...">
                    </div>

                    <label class="dll-checkbox-pill" style="font-size: 0.82rem;">
                        <input type="checkbox" name="link_if_exists" value="1">
                        <span><?= e(__('admin.add_record_link_opt')) ?></span>
                    </label>

                    <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= icon('plus', 14) ?> <?= e(__('admin.add_record_btn')) ?></button>
                </form>
            </section>

            <section class="dll-card">
                <h3 style="margin-top: 0;"><?= icon('link', 16) ?> <?= e(__('admin.merge_orphans_title')) ?> (<?= (int) ($data['orphan_count'] ?? 0) ?>)</h3>
                <p class="dll-muted" style="font-size: 0.85rem;"><?= e(__('admin.merge_orphans_desc')) ?></p>
                <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="records">
                    <input type="hidden" name="act" value="merge_records">
                    <input type="text" name="player_name" class="dll-input" required placeholder="Exact player_name in completions">
                    <input type="text" name="target_username" class="dll-input" required placeholder="Target account @username">
                    <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('admin.merge_btn')) ?></button>
                </form>
            </section>
        </div>
    </div>

<?php elseif ($section === 'levels'): ?>
    <?php
    $ed = $data['edit_level'] ?? null;
    $edTags = (array) ($data['edit_level_tags'] ?? []);
    $allTags = (array) ($data['all_tags'] ?? []);
    ?>
    <div class="dll-detail-columns">
        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= e(__('admin.add_level_title')) ?><?= $ed ? ' — #' . (int) $ed['position'] . ' ' . e((string) $ed['name']) : '' ?></h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" id="dll-admin-level-form">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="levels">
                <input type="hidden" name="act" value="save_level">
                <input type="hidden" name="id" value="<?= $ed ? (int) $ed['id'] : 0 ?>">

                <div class="dll-field">
                    <label for="adm-gdid"><?= e(__('level.id')) ?></label>
                    <input id="adm-gdid" type="text" name="level_id" class="dll-input" placeholder="e.g. 86407629" value="<?= e((string) ($ed['level_id'] ?? '')) ?>">
                </div>

                <div class="dll-grid dll-grid-3">
                    <div class="dll-field"><label>Rank #</label><input type="number" name="position" min="1" class="dll-input" required value="<?= e((string) ($ed['position'] ?? (count($data['levels'] ?? []) + 1))) ?>"></div>
                    <div class="dll-field" style="grid-column: span 2;"><label>Level Name</label><input id="adm-lname" type="text" name="name" class="dll-input" required value="<?= e((string) ($ed['name'] ?? '')) ?>"></div>
                </div>

                <div class="dll-grid dll-grid-3">
                    <div class="dll-field"><label><?= e(__('level.publisher')) ?></label><input id="adm-pub" type="text" name="publisher" class="dll-input" required value="<?= e((string) ($ed['publisher'] ?? '')) ?>"></div>
                    <div class="dll-field"><label><?= e(__('level.verifier')) ?></label><input type="text" name="verifier" class="dll-input" value="<?= e((string) ($ed['verifier'] ?? '')) ?>"></div>
                    <div class="dll-field"><label>List %</label><input type="number" name="requirement" min="1" max="100" class="dll-input" value="<?= e((string) ($ed['requirement'] ?? 100)) ?>"></div>
                </div>

                <div class="dll-grid dll-grid-2">
                    <div class="dll-field"><label><?= e(__('level.creators')) ?></label><input id="adm-creator" type="text" name="creator" class="dll-input" value="<?= e((string) ($ed['creator'] ?? '')) ?>"></div>
                    <div class="dll-field"><label>Verification Video URL</label><input type="url" name="video_url" class="dll-input" required value="<?= e((string) ($ed['video_url'] ?? '')) ?>"></div>
                </div>

                <!-- Banner Settings + Live Preview (item 5.4) -->
                <div class="dll-card" style="padding: 14px; background: var(--input-bg);">
                    <strong style="display: block; margin-bottom: 10px;"><?= icon('image', 15) ?> <?= e(__('admin.banner_section')) ?></strong>
                    <div class="dll-form-stack">
                        <div class="dll-field"><label><?= e(__('admin.banner_url_label')) ?></label><input id="adm-burl" type="text" name="banner_url" class="dll-input" value="<?= e((string) ($ed['banner_url'] ?? '')) ?>"></div>
                        <div class="dll-grid dll-grid-2">
                            <div class="dll-field"><label><?= e(__('admin.banner_anim_label')) ?></label><input id="adm-banim" type="text" name="banner_animated_url" class="dll-input" value="<?= e((string) ($ed['banner_animated_url'] ?? '')) ?>"></div>
                            <div class="dll-field"><label><?= e(__('admin.banner_pos_label')) ?></label><input id="adm-bpos" type="text" name="banner_position" class="dll-input" value="<?= e((string) ($ed['banner_position'] ?? 'center')) ?>"></div>
                        </div>
                        <div id="dll-banner-live-preview" style="position: relative; height: 96px; border-radius: 10px; overflow: hidden; border: 1px solid var(--card-border); background: var(--card-bg); display: flex; align-items: center; padding: 0 18px;">
                            <img id="dll-banner-preview-img" src="<?= e((string) ($ed['banner_url'] ?? '')) ?>" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:<?= e((string) ($ed['banner_position'] ?? 'center')) ?>;opacity:<?= !empty($ed['banner_url']) ? '0.6' : '0' ?>;">
                            <span style="position: relative; z-index: 2; font-weight: 800; font-size: 1.15rem; text-shadow: 0 2px 10px rgba(0,0,0,0.65);" id="dll-banner-preview-title"><?= e((string) ($ed['name'] ?? 'Banner Preview')) ?></span>
                        </div>
                    </div>
                </div>

                <div class="dll-grid dll-grid-3">
                    <div class="dll-field"><label><?= e(__('level.password')) ?></label><input id="adm-lpw" type="text" name="level_password" class="dll-input" value="<?= e((string) ($ed['level_password'] ?? '')) ?>"></div>
                    <div class="dll-field"><label><?= e(__('level.version')) ?></label><input id="adm-gdv" type="text" name="gd_version" class="dll-input" value="<?= e((string) ($ed['gd_version'] ?? '')) ?>"></div>
                    <div class="dll-field"><label><?= e(__('level.length')) ?></label><input id="adm-llen" type="text" name="level_length" class="dll-input" value="<?= e((string) ($ed['level_length'] ?? '')) ?>"></div>
                    <div class="dll-field"><label><?= e(__('level.objects')) ?></label><input id="adm-objs" type="number" name="object_count" class="dll-input" value="<?= e((string) ($ed['object_count'] ?? '')) ?>"></div>
                    <div class="dll-field"><label><?= e(__('level.song')) ?></label><input id="adm-song" type="text" name="song" class="dll-input" value="<?= e((string) ($ed['song'] ?? '')) ?>"></div>
                    <div class="dll-field"><label>Newgrounds Song ID</label><input id="adm-songid" type="text" name="song_id" class="dll-input" placeholder="e.g. 467339" value="<?= e((string) ($ed['song_id'] ?? '')) ?>"></div>
                </div>

                <div class="dll-field"><label><?= e(__('admin.position_note_label')) ?></label><input type="text" name="position_note" class="dll-input"></div>

                <div class="dll-field">
                    <label><?= e(__('filters.tags')) ?> (<?= count($allTags) ?>)</label>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px; max-height: 220px; overflow-y: auto; padding: 6px; border: 1px solid var(--card-border); border-radius: 10px;">
                        <?php foreach ($allTags as $tg): ?>
                            <label class="dll-checkbox-pill" style="padding: 4px 9px; font-size: 0.78rem;">
                                <input type="checkbox" name="tag_ids[]" value="<?= (int) $tg['id'] ?>" <?= in_array((int) $tg['id'], $edTags, true) ? 'checked' : '' ?>>
                                <span class="dll-tag-dot" style="background: <?= e((string) $tg['color']) ?>"></span>
                                <span><?= e((string) $tg['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('admin.save_level_btn')) ?></button>
                    <?php if ($ed): ?><a class="dll-btn" href="<?= e(url('admin?section=levels')) ?>"><?= e(__('common.cancel')) ?></a><?php endif; ?>
                </div>
            </form>
        </section>

        <!-- Drag-and-Drop Level List (item 4.6) -->
        <section class="dll-card" style="max-height: 820px; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <h2 style="margin: 0;"><?= e(__('admin.sec_levels')) ?> (<?= count($data['levels'] ?? []) ?>)</h2>
                <button type="button" id="dll-save-order-btn" class="dll-btn dll-btn-primary dll-btn-sm" style="display: none;"><?= icon('check', 13) ?> <?= e(__('admin.save_order_btn')) ?></button>
            </div>
            <ul class="dll-kv-list" id="dll-drag-levels">
                <?php foreach ((array) ($data['levels'] ?? []) as $lv): ?>
                    <li class="dll-kv-item dll-drag-item" draggable="true" data-level-id="<?= (int) $lv['id'] ?>">
                        <span style="display: flex; align-items: center; gap: 6px;">
                            <?= icon('grip', 14) ?>
                            <strong style="color: var(--accent);">#<?= (int) $lv['position'] ?></strong>
                            <?= e((string) $lv['name']) ?>
                            <?php if (!empty($lv['banner_url']) || !empty($lv['banner_animated_url'])): ?><?= icon('image', 13) ?><?php endif; ?>
                        </span>
                        <div style="display: flex; gap: 5px;">
                            <a class="dll-btn dll-btn-sm" href="<?= e(url('admin?section=levels&edit_level=' . (int) $lv['id'])) ?>">Edit</a>
                            <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="section" value="levels">
                                <input type="hidden" name="act" value="delete_level">
                                <input type="hidden" name="id" value="<?= (int) $lv['id'] ?>">
                                <button type="submit" class="dll-btn dll-btn-sm" style="color: var(--danger);"><?= icon('x', 13) ?></button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

    <!-- Batch Level Import from CSV / JSON (Item 44) -->
    <section class="dll-card" style="margin-top: 18px;">
        <h2 style="margin: 0 0 6px;"><?= icon('upload', 18) ?> <?= e(__('admin.batch_import_title')) ?></h2>
        <p class="dll-muted" style="margin: 0 0 12px; font-size: 0.85rem;"><?= e(__('admin.batch_import_desc')) ?></p>
        <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="levels">
            <input type="hidden" name="act" value="import_levels_batch">
            <textarea name="batch_payload" rows="6" class="dll-input" style="font-family: var(--font-mono); font-size: 0.8rem;" placeholder='JSON: [{"position":1,"name":"Tidal Wave","publisher":"OniLink","verifier":"Zoink","requirement":55,"level_id":"86407629","song_id":"123456","video_url":"https://youtu.be/..."}]&#10;OR CSV: position,name,publisher,verifier,requirement,video_url,level_id,song,song_id,level_length'></textarea>
            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm" style="align-self: flex-start;">
                <?= icon('upload', 14) ?> <span><?= e(__('admin.batch_import_btn')) ?></span>
            </button>
        </form>
    </section>

<?php elseif ($section === 'pending'): ?>
    <div class="dll-grid dll-grid-2">
        <section class="dll-card">
            <h2 style="margin-top: 0;">+ <?= e(__('pending.add_title')) ?></h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="pending">
                <input type="hidden" name="act" value="save_pending">
                <input id="pend-gdid" type="text" name="level_id" class="dll-input" placeholder="GD Level ID">
                <input id="pend-name" type="text" name="name" class="dll-input" required placeholder="Level name">
                <div class="dll-grid dll-grid-2">
                    <input id="pend-pub" type="text" name="publisher" class="dll-input" placeholder="Publisher">
                    <input id="pend-ver" type="text" name="verifier" class="dll-input" placeholder="Verifier">
                </div>
                <input id="pend-creators" type="text" name="creators" class="dll-input" placeholder="Creators (comma-separated)">
                <div class="dll-grid dll-grid-3">
                    <input type="text" name="expected_rank" class="dll-input" placeholder="e.g. #1–#3">
                    <input type="number" name="expected_position" min="1" class="dll-input" placeholder="Est. #">
                    <input type="text" name="eta_label" class="dll-input" placeholder="ETA (e.g. This week)">
                </div>
                <select name="status" class="dll-select">
                    <option value="placing_soon"><?= e(__('pending.status_placing_soon')) ?></option>
                    <option value="voting"><?= e(__('pending.status_voting')) ?></option>
                    <option value="queued" selected><?= e(__('pending.status_queued')) ?></option>
                </select>
                <input type="url" name="video_url" class="dll-input" placeholder="Verification video URL">
                <input type="text" name="banner_url" class="dll-input" placeholder="Optional banner URL">
                <input type="text" name="notes" class="dll-input" placeholder="Short note">
                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('pending.add_btn')) ?></button>
            </form>
        </section>

        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= icon('clock', 18) ?> <?= e(__('pending.title')) ?> (<?= count($data['pending_levels'] ?? []) ?>)</h2>
            <ul class="dll-kv-list">
                <?php foreach ((array) ($data['pending_levels'] ?? []) as $pl): ?>
                    <li class="dll-kv-item" style="flex-wrap: wrap; gap: 8px;">
                        <div>
                            <strong><?= e((string) $pl['name']) ?></strong>
                            <?php if (!empty($pl['expected_rank'])): ?>
                                <span class="dll-badge" style="margin-left: 6px;"><?= e((string) $pl['expected_rank']) ?></span>
                            <?php endif; ?>
                            <div class="dll-muted" style="font-size: 0.78rem;">
                                <?= e((string) ($pl['verifier'] ?: '—')) ?> · <?= e(__('pending.status_' . (string) ($pl['status'] ?? 'queued'))) ?>
                            </div>
                        </div>
                        <div style="display: flex; gap: 5px; align-items: center;">
                            <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('admin?section=levels&from_pending=' . (int) $pl['id'])) ?>"><?= e(__('pending.place_now')) ?> →</a>
                            <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="section" value="pending">
                                <input type="hidden" name="act" value="mark_pending_placed">
                                <input type="hidden" name="id" value="<?= (int) $pl['id'] ?>">
                                <button type="submit" class="dll-btn dll-btn-sm" title="Mark Placed"><?= icon('check', 13) ?></button>
                            </form>
                            <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="section" value="pending">
                                <input type="hidden" name="act" value="delete_pending">
                                <input type="hidden" name="id" value="<?= (int) $pl['id'] ?>">
                                <button type="submit" class="dll-btn dll-btn-sm" style="color: var(--danger);"><?= icon('x', 13) ?></button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

<?php elseif ($section === 'upcoming'): ?>
    <div class="dll-grid dll-grid-2">
        <section class="dll-card">
            <h2 style="margin-top: 0;">+ <?= e(__('upcoming.add_title')) ?></h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="upcoming">
                <input type="hidden" name="act" value="save_upcoming">
                <input type="text" name="name" class="dll-input" required placeholder="Level name">
                <div class="dll-grid dll-grid-2">
                    <input type="text" name="creators" class="dll-input" placeholder="Creators">
                    <input type="text" name="verifier" class="dll-input" placeholder="Verifier">
                </div>
                <div class="dll-grid dll-grid-3">
                    <input type="number" name="wr_percent" min="0" max="100" value="0" class="dll-input" placeholder="WR %">
                    <input type="text" name="wr_holder" class="dll-input" placeholder="WR Holder">
                    <input type="text" name="expected_rank" class="dll-input" placeholder="Top 1">
                </div>
                <select name="status" class="dll-select">
                    <option value="verifying">Verifying</option>
                    <option value="decorating">Decorating</option>
                    <option value="open_verification">Open Verification</option>
                    <option value="verified_soon">Verified Soon</option>
                </select>
                <input type="url" name="video_url" class="dll-input" placeholder="Preview video URL">
                <input type="text" name="notes" class="dll-input" placeholder="Short note">
                <button type="submit" class="dll-btn dll-btn-primary">Save Upcoming</button>
            </form>
        </section>
        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= e(__('nav.upcoming')) ?></h2>
            <ul class="dll-kv-list">
                <?php foreach ((array) ($data['upcoming'] ?? []) as $u): ?>
                    <li class="dll-kv-item">
                        <span><strong><?= e((string) $u['name']) ?></strong> · WR <?= (int) $u['wr_percent'] ?>% (<?= e((string) $u['status']) ?>)</span>
                        <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="section" value="upcoming">
                            <input type="hidden" name="act" value="delete_upcoming">
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <button type="submit" class="dll-btn dll-btn-sm"><?= icon('x', 13) ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

<?php elseif ($section === 'tags'): ?>
    <div class="dll-detail-columns">
        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= e(__('admin.sec_tags')) ?> (<?= count($data['tags'] ?? []) ?>)</h2>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead><tr><th>Category</th><th>Name</th><th>Slug</th><th>Used</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ((array) ($data['tags'] ?? []) as $tg): ?>
                            <tr>
                                <td><span class="dll-pill"><?= e((string) $tg['category']) ?></span></td>
                                <td><span class="dll-tag-dot" style="display:inline-block;background:<?= e((string) $tg['color']) ?>;"></span> <strong><?= e((string) $tg['name']) ?></strong></td>
                                <td><code><?= e((string) $tg['slug']) ?></code></td>
                                <td><?= (int) $tg['usage_count'] ?></td>
                                <td>
                                    <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="section" value="tags">
                                        <input type="hidden" name="act" value="delete_tag">
                                        <input type="hidden" name="id" value="<?= (int) $tg['id'] ?>">
                                        <button type="submit" class="dll-btn dll-btn-sm"><?= icon('x', 13) ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="dll-card" style="align-self: start;">
            <h3 style="margin-top: 0;">+ New Tag</h3>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="tags">
                <input type="hidden" name="act" value="create_tag">
                <select name="category" class="dll-select">
                    <option value="version">Version</option><option value="length">Length</option>
                    <option value="gameplay" selected>Gameplay</option><option value="mode">Mode</option><option value="other">Other</option>
                </select>
                <input type="text" name="name" class="dll-input" required placeholder="Tag name">
                <input type="color" name="color" value="#6366f1" style="height: 38px; width: 100%;">
                <button type="submit" class="dll-btn dll-btn-primary">Create Tag</button>
            </form>
        </section>
    </div>

<?php elseif ($section === 'achievements'): ?>
    <div class="dll-grid dll-grid-2">
        <section class="dll-card">
            <h2 style="margin-top: 0;">+ New Achievement</h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 22px;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="achievements">
                <input type="hidden" name="act" value="create_achievement">
                <input type="text" name="name" class="dll-input" required placeholder="Achievement title">
                <input type="text" name="description" class="dll-input" placeholder="Description">
                <input type="text" name="image_url" class="dll-input" placeholder="Optional icon URL">
                <input type="color" name="color" value="#f59e0b" style="height: 38px; width: 100%;">
                <button type="submit" class="dll-btn dll-btn-primary">Create Achievement</button>
            </form>

            <h3><?= icon('trophy', 16) ?> <?= e(__('admin.grant_ach_title')) ?></h3>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="achievements">
                <input type="hidden" name="act" value="grant_achievement">
                <select name="achievement_id" class="dll-select" required>
                    <?php foreach ((array) ($data['achievements'] ?? []) as $ach): ?>
                        <option value="<?= (int) $ach['id'] ?>"><?= e((string) $ach['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="username" class="dll-input" required placeholder="Player username">
                <input type="text" name="grant_note" class="dll-input" placeholder="Optional note">
                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('admin.grant_btn')) ?></button>
            </form>
        </section>

        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= e(__('admin.sec_achievements')) ?></h2>
            <ul class="dll-kv-list">
                <?php foreach ((array) ($data['achievements'] ?? []) as $ach): ?>
                    <li class="dll-kv-item">
                        <span><strong><?= e((string) $ach['name']) ?></strong> <small class="dll-muted"><?= e((string) ($ach['description'] ?? '')) ?></small></span>
                        <span class="dll-pill"><?= (int) $ach['holders_count'] ?> holders</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>

<?php elseif ($section === 'clans'): ?>
    <section class="dll-card">
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead><tr><th>Clan</th><th>Owner</th><th>Members</th><th>Policy</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($data['clans'] ?? []) as $c): ?>
                        <tr>
                            <td><span class="dll-clan-tag">[<?= e((string) $c['tag']) ?>]</span> <strong><?= e((string) $c['name']) ?></strong> <?= !empty($c['is_verified']) ? icon('check', 13) : '' ?></td>
                            <td>@<?= e((string) $c['owner_username']) ?></td>
                            <td><?= (int) $c['member_count'] ?></td>
                            <td><?= e((string) $c['join_policy']) ?></td>
                            <td>
                                <form method="post" action="<?= e($actionUrl) ?>" style="display: inline-flex; gap: 6px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="section" value="clans">
                                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                    <button type="submit" name="act" value="clan_verify" class="dll-btn dll-btn-sm">Verify</button>
                                    <button type="submit" name="act" value="clan_delete" class="dll-btn dll-btn-sm" style="color: var(--danger);">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($section === 'packs'): ?>
    <div class="dll-grid dll-grid-2">
        <section class="dll-card">
            <h2 style="margin-top: 0;">+ New Approved Pack</h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="packs">
                <input type="hidden" name="act" value="create_pack">
                <input type="text" name="name" class="dll-input" required placeholder="Pack name">
                <input type="text" name="description" class="dll-input" placeholder="Description">
                <div class="dll-grid dll-grid-2">
                    <input type="number" step="0.01" min="0" name="bonus_points" class="dll-input" value="25.00">
                    <input type="color" name="color" value="#6366f1" style="height: 40px; width: 100%;">
                </div>
                <select name="demon_ids[]" multiple size="8" class="dll-select" required>
                    <?php foreach ((array) ($data['all_levels'] ?? []) as $lv): ?>
                        <option value="<?= (int) $lv['id'] ?>">#<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="dll-btn dll-btn-primary">Create Pack</button>
            </form>
        </section>

        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= e(__('admin.sec_packs')) ?></h2>
            <?php foreach ((array) ($data['packs'] ?? []) as $p): ?>
                <form method="post" action="<?= e($actionUrl) ?>" class="dll-kv-item" style="gap: 6px; margin-bottom: 8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="packs">
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <input type="text" name="name" value="<?= e((string) $p['name']) ?>" class="dll-input" style="max-width: 170px; padding: 4px 8px;">
                    <input type="number" step="0.01" name="bonus_points" value="<?= e((string) $p['bonus_points']) ?>" class="dll-input" style="width: 82px; padding: 4px 8px;">
                    <button type="submit" name="act" value="update_pack" class="dll-btn dll-btn-primary dll-btn-sm">Save</button>
                    <button type="submit" name="act" value="delete_pack" class="dll-btn dll-btn-sm"><?= icon('x', 13) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    </div>

<?php elseif ($section === 'users'): ?>
    <section class="dll-card">
        <form method="get" action="<?= e(url('admin')) ?>" style="display: flex; gap: 8px; margin-bottom: 14px;">
            <input type="hidden" name="section" value="users">
            <input type="search" name="q" class="dll-input" value="<?= e((string) ($userQuery ?? '')) ?>" placeholder="Search user...">
            <button type="submit" class="dll-btn dll-btn-primary">Search</button>
        </form>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead><tr><th>User</th><th>Points</th><th>Role / Bonus / Ban / Reset</th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($data['users'] ?? []) as $u): ?>
                        <tr>
                            <td>
                                <strong><?= e((string) ($u['display_name'] ?: $u['username'])) ?></strong>
                                <div class="dll-muted" style="font-size: 0.78rem;">@<?= e((string) $u['username']) ?></div>
                            </td>
                            <td style="color: var(--accent); font-weight: 800;"><?= e(number_format((float) $u['points'], 2)) ?></td>
                            <td>
                                <form method="post" action="<?= e($actionUrl) ?>" style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="section" value="users">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="username" value="<?= e((string) $u['username']) ?>">
                                    <?php if ($isOwner): ?>
                                        <select name="role" class="dll-select" style="width: auto; padding: 5px 8px;">
                                            <?php foreach (['player', 'list_helper', 'list_editor', 'owner'] as $rOpt): ?>
                                                <option value="<?= $rOpt ?>" <?= $u['role'] === $rOpt ? 'selected' : '' ?>><?= $rOpt ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                    <input type="number" step="0.01" name="bonus_points" class="dll-input" style="width: 90px; padding: 5px 8px;" value="<?= e((string) $u['bonus_points']) ?>">
                                    <label style="font-size: 0.8rem;"><input type="checkbox" name="is_banned" value="1" <?= !empty($u['is_banned']) ? 'checked' : '' ?>> Ban</label>
                                    <button type="submit" name="act" value="update_user" class="dll-btn dll-btn-primary dll-btn-sm">Save</button>
                                    <button type="submit" name="act" value="gen_reset_link" class="dll-btn dll-btn-sm" title="Generate 1-time reset link"><?= icon('lock', 13) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($section === 'staff_activity'): ?>
    <?php
    $sa = (array) ($data['staff_activity'] ?? []);
    $sum = (array) ($sa['summary'] ?? []);
    $members = (array) ($sa['members'] ?? []);
    $maxRev30 = max(1, (int) ($sa['max_rev_30d'] ?? 1));
    $daily = (array) ($sa['daily'] ?? []);
    $dailyMax = max(1, (int) ($sa['daily_max'] ?? 1));
    $fmtDuration = static function (?float $mins): string {
        if ($mins === null) return '—';
        if ($mins < 60) return (int) round($mins) . 'm';
        $hrs = $mins / 60;
        if ($hrs < 48) return number_format($hrs, 1) . 'h';
        return number_format($hrs / 24, 1) . 'd';
    };
    ?>
    <div class="dll-grid dll-grid-4" style="gap: 12px; margin-bottom: 18px;">
        <section class="dll-card" style="padding: 16px;">
            <small class="dll-muted"><?= e(__('admin.sa_pending_now')) ?></small>
            <div style="font-size: 1.85rem; font-weight: 900; color: <?= (int) ($sum['pending_now'] ?? 0) > 0 ? 'var(--warning)' : 'var(--success)' ?>;">
                <?= (int) ($sum['pending_now'] ?? 0) ?>
            </div>
            <small class="dll-muted"><?= e(__('admin.sa_oldest_pending')) ?>: <?= e($fmtDuration(isset($sum['oldest_pending_min']) ? (float) $sum['oldest_pending_min'] : null)) ?></small>
        </section>
        <section class="dll-card" style="padding: 16px;">
            <small class="dll-muted"><?= e(__('admin.sa_avg_wait_30d')) ?></small>
            <div style="font-size: 1.85rem; font-weight: 900; color: var(--accent);">
                <?= e($fmtDuration(isset($sum['avg_wait_30d_min']) ? (float) $sum['avg_wait_30d_min'] : null)) ?>
            </div>
        </section>
        <section class="dll-card" style="padding: 16px;">
            <small class="dll-muted"><?= e(__('admin.sa_reviewed_7d')) ?></small>
            <div style="font-size: 1.85rem; font-weight: 900;"><?= (int) ($sum['reviewed_7d'] ?? 0) ?></div>
        </section>
        <section class="dll-card" style="padding: 16px;">
            <small class="dll-muted"><?= e(__('admin.sa_reviewed_30d')) ?></small>
            <div style="font-size: 1.85rem; font-weight: 900;"><?= (int) ($sum['reviewed_30d'] ?? 0) ?></div>
        </section>
    </div>

    <!-- 14-Day Daily Moderation Activity Chart -->
    <section class="dll-card" style="margin-bottom: 18px;">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px;">
            <h2 style="margin: 0; font-size: 1.08rem;"><?= icon('chart', 17) ?> <?= e(__('admin.sa_daily_chart')) ?></h2>
            <div style="display: flex; gap: 12px; font-size: 0.78rem;" class="dll-muted">
                <span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--success);margin-right:4px;"></span>Approved</span>
                <span><span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:var(--danger);margin-right:4px;"></span>Rejected</span>
            </div>
        </div>
        <div style="display: grid; grid-template-columns: repeat(14, minmax(0, 1fr)); gap: 6px; align-items: end; height: 140px; padding-top: 12px;">
            <?php foreach ($daily as $dRow): ?>
                <?php
                $tot = (int) ($dRow['total'] ?? 0);
                $app = (int) ($dRow['approved'] ?? 0);
                $rej = (int) ($dRow['rejected'] ?? 0);
                $barH = $tot > 0 ? max(8, (int) round(($tot / $dailyMax) * 100)) : 3;
                $appPct = $tot > 0 ? (int) round(($app / $tot) * 100) : 0;
                ?>
                <div style="display: flex; flex-direction: column; align-items: center; gap: 4px; height: 100%; justify-content: flex-end;" title="<?= e((string) $dRow['day']) ?>: <?= $app ?> approved / <?= $rej ?> rejected">
                    <span class="dll-muted" style="font-size: 0.7rem; font-weight: 700;"><?= $tot > 0 ? $tot : '' ?></span>
                    <div style="width: 100%; max-width: 28px; height: <?= $barH ?>px; border-radius: 6px; overflow: hidden; display: flex; flex-direction: column; justify-content: flex-end; background: var(--input-bg);">
                        <?php if ($tot > 0): ?>
                            <?php if ($rej > 0): ?><div style="height: <?= 100 - $appPct ?>%; background: var(--danger);"></div><?php endif; ?>
                            <?php if ($app > 0): ?><div style="height: <?= $appPct ?>%; background: var(--success);"></div><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <span class="dll-muted" style="font-size: 0.68rem;"><?= e((string) $dRow['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Per-Staff Activity Breakdown -->
    <section class="dll-card">
        <h2 style="margin: 0 0 12px; font-size: 1.08rem;"><?= icon('users', 17) ?> <?= e(__('admin.sa_team_table')) ?></h2>
        <?php if ($members === []): ?>
            <p class="dll-muted" style="margin: 0;"><?= e(__('contacts.empty')) ?></p>
        <?php else: ?>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr>
                            <th><?= e(__('admin.sa_col_staff')) ?></th>
                            <th><?= e(__('admin.sa_col_7d')) ?></th>
                            <th><?= e(__('admin.sa_col_30d')) ?></th>
                            <th><?= e(__('admin.sa_col_total')) ?></th>
                            <th><?= e(__('admin.sa_col_avg_wait')) ?></th>
                            <th><?= e(__('admin.sa_col_audit_30d')) ?></th>
                            <th><?= e(__('admin.sa_col_last_active')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $m): ?>
                            <?php
                            $r30 = (int) $m['rev_30d'];
                            $wPct = $r30 > 0 ? max(6, (int) round(($r30 / $maxRev30) * 100)) : 0;
                            $inact = $m['inactive_days'];
                            $isStale = ($inact === null && (int) $m['rev_total'] === 0 && (int) $m['audit_30d'] === 0) || ($inact !== null && $inact >= 14);
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('players/' . (int) $m['id'])) ?>" style="font-weight: 800;"><?= e((string) $m['display_name']) ?></a>
                                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 2px;">
                                        <small class="dll-muted">@<?= e((string) $m['username']) ?></small>
                                        <span class="dll-pill" style="font-size: 0.68rem; padding: 1px 6px;"><?= e((string) $m['role']) ?></span>
                                    </div>
                                </td>
                                <td><strong><?= (int) $m['rev_7d'] ?></strong></td>
                                <td style="min-width: 140px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <strong style="color: var(--accent); min-width: 24px;"><?= $r30 ?></strong>
                                        <div style="flex: 1; height: 8px; border-radius: 999px; background: var(--input-bg); overflow: hidden;">
                                            <div style="height: 100%; width: <?= $wPct ?>%; background: var(--accent); border-radius: 999px;"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong><?= (int) $m['rev_total'] ?></strong>
                                    <?php if ((int) $m['rev_total'] > 0): ?>
                                        <div class="dll-muted" style="font-size: 0.74rem;">
                                            <span style="color: var(--success);">✓<?= (int) $m['rev_approved'] ?></span> /
                                            <span style="color: var(--danger);">✕<?= (int) $m['rev_rejected'] ?></span>
                                            (<?= e(number_format((float) $m['approval_rate'], 0)) ?>%)
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($fmtDuration($m['avg_wait_min'])) ?></td>
                                <td>
                                    <strong><?= (int) $m['audit_30d'] ?></strong>
                                    <small class="dll-muted">(7d: <?= (int) $m['audit_7d'] ?>)</small>
                                </td>
                                <td>
                                    <?php if ($m['last_active'] !== ''): ?>
                                        <span class="dll-muted" style="font-size: 0.82rem;"><?= e(substr((string) $m['last_active'], 0, 16)) ?></span>
                                    <?php else: ?>
                                        <span class="dll-muted">—</span>
                                    <?php endif; ?>
                                    <?php if ($isStale): ?>
                                        <div><span class="dll-pill is-warn" style="font-size: 0.68rem; margin-top: 3px;"><?= e(__('admin.sa_inactive_badge')) ?></span></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($section === 'platform' && $isOwner): ?>
    <div class="dll-grid dll-grid-2" style="margin-bottom: 18px;">
        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= icon('bot', 18) ?> Bot API Tokens &amp; Migrations</h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 16px;">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="platform">
                <input type="hidden" name="act" value="create_api_token">
                <input type="text" name="name" class="dll-input" required placeholder="e.g. Discord Bot Production">
                <input type="text" name="scopes" class="dll-input" value="read,notify,sync,admin" placeholder="read,notify,sync,admin">
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm">Generate Token</button>
            </form>
            <ul class="dll-kv-list">
                <?php foreach ((array) ($data['api_tokens'] ?? []) as $tok): ?>
                    <li class="dll-kv-item">
                        <span><strong><?= e((string) $tok['name']) ?></strong> <code><?= e((string) $tok['scopes']) ?></code></span>
                        <?php if (!empty($tok['is_active'])): ?>
                            <form method="post" action="<?= e($actionUrl) ?>" style="margin:0;">
                                <?= csrf_field() ?><input type="hidden" name="section" value="platform"><input type="hidden" name="act" value="revoke_api_token"><input type="hidden" name="id" value="<?= (int) $tok['id'] ?>">
                                <button type="submit" class="dll-btn dll-btn-sm">Revoke</button>
                            </form>
                        <?php else: ?><span class="dll-muted">Revoked</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 16px 0;">
            <h3 style="margin-top: 0;"><?= icon('shield', 16) ?> Staff Badges</h3>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 16px;">
                <?= csrf_field() ?><input type="hidden" name="section" value="platform"><input type="hidden" name="act" value="assign_badge">
                <input type="text" name="username" class="dll-input" required placeholder="Username">
                <select name="badge_id" class="dll-select">
                    <?php foreach ((array) ($data['staff_badges'] ?? []) as $sb): ?>
                        <option value="<?= (int) $sb['id'] ?>"><?= e((string) $sb['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm">Grant Badge</button>
                    <button type="submit" name="remove" value="1" class="dll-btn dll-btn-sm">Remove</button>
                </div>
            </form>

            <form method="post" action="<?= e($actionUrl) ?>">
                <?= csrf_field() ?><input type="hidden" name="section" value="platform"><input type="hidden" name="act" value="run_migrations">
                <button type="submit" class="dll-btn dll-btn-sm"><?= icon('play', 14) ?> <?= e(__('admin.run_migrations_btn')) ?></button>
            </form>
        </section>

        <section class="dll-card">
            <h2 style="margin-top: 0;"><?= icon('globe', 18) ?> Translations &amp; Guidelines</h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 18px;">
                <?= csrf_field() ?><input type="hidden" name="section" value="platform"><input type="hidden" name="act" value="save_translation">
                <div class="dll-grid dll-grid-2">
                    <select name="locale" class="dll-select"><option value="ru">RU</option><option value="en">EN</option></select>
                    <input type="text" name="translation_key" class="dll-input" required placeholder="nav.main_list">
                </div>
                <input type="text" name="value" class="dll-input" required placeholder="Custom text...">
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm">Save Translation</button>
            </form>

            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
                <?= csrf_field() ?><input type="hidden" name="section" value="platform"><input type="hidden" name="act" value="save_guidelines">
                <select name="locale" class="dll-select"><option value="ru">Guidelines RU</option><option value="en">Guidelines EN</option></select>
                <textarea name="content" rows="4" class="dll-input" placeholder="Custom list guidelines..."><?= e((string) ($data['guidelines_ru'] ?? '')) ?></textarea>
                <button type="submit" class="dll-btn dll-btn-sm">Save Guidelines</button>
            </form>
        </section>
    </div>

    <!-- Home Hero Text Editor (Main Menu Heading & Subtitle) -->
    <section class="dll-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 6px;"><?= icon('sparkles', 18) ?> <?= e(__('admin.hero_title_section')) ?></h2>
        <p class="dll-muted" style="margin: 0 0 14px; font-size: 0.86rem;"><?= e(__('admin.hero_desc')) ?></p>
        <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="platform">
            <input type="hidden" name="act" value="save_home_hero">
            <div class="dll-grid dll-grid-2">
                <div class="dll-field">
                    <label for="adm-hero-t-ru"><?= e(__('admin.hero_title_ru')) ?></label>
                    <textarea id="adm-hero-t-ru" name="hero_title_ru" rows="2" class="dll-input" maxlength="500"><?= e((string) ($data['hero_title_ru'] ?? '')) ?></textarea>
                </div>
                <div class="dll-field">
                    <label for="adm-hero-t-en"><?= e(__('admin.hero_title_en')) ?></label>
                    <textarea id="adm-hero-t-en" name="hero_title_en" rows="2" class="dll-input" maxlength="500"><?= e((string) ($data['hero_title_en'] ?? '')) ?></textarea>
                </div>
                <div class="dll-field">
                    <label for="adm-hero-s-ru"><?= e(__('admin.hero_subtitle_ru')) ?></label>
                    <textarea id="adm-hero-s-ru" name="hero_subtitle_ru" rows="2" class="dll-input" maxlength="500"><?= e((string) ($data['hero_subtitle_ru'] ?? '')) ?></textarea>
                </div>
                <div class="dll-field">
                    <label for="adm-hero-s-en"><?= e(__('admin.hero_subtitle_en')) ?></label>
                    <textarea id="adm-hero-s-en" name="hero_subtitle_en" rows="2" class="dll-input" maxlength="500"><?= e((string) ($data['hero_subtitle_en'] ?? '')) ?></textarea>
                </div>
            </div>
            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm" style="align-self: flex-start;">
                <?= icon('check', 14) ?> <span><?= e(__('admin.hero_save_btn')) ?></span>
            </button>
        </form>
    </section>

    <!-- Telegram & Discord Daily Digest Publisher (Item 11) -->
    <section class="dll-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 6px;"><?= icon('telegram', 18) ?> <?= e(__('admin.digest_title')) ?></h2>
        <p class="dll-muted" style="margin: 0 0 12px; font-size: 0.86rem;"><?= e(__('admin.digest_desc')) ?></p>
        <form method="post" action="<?= e($actionUrl) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="platform">
            <input type="hidden" name="act" value="flush_daily_digest">
            <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= icon('send', 14) ?> <span><?= e(__('admin.digest_btn')) ?></span>
            </button>
        </form>
    </section>

    <!-- Staff Audit Logs (item 4.3) -->
    <section class="dll-card">
        <h2 style="margin-top: 0;"><?= icon('history', 18) ?> Audit Logs</h2>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Summary</th></tr></thead>
                <tbody>
                    <?php foreach ((array) ($data['audit_logs'] ?? []) as $al): ?>
                        <tr>
                            <td class="dll-muted"><?= e((string) $al['created_at']) ?></td>
                            <td><strong>@<?= e((string) $al['actor_username']) ?></strong></td>
                            <td><code><?= e((string) $al['action']) ?></code></td>
                            <td><?= e((string) $al['summary']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<script>
(() => {
    const CFG = window.DLL_CONFIG || {};
    const base = CFG.basePath || '';

    // 1. Chunked AJAX Points Sync with live progress bar (6.1)
    const syncBtn = document.getElementById('dll-chunk-sync-btn');
    if (syncBtn) {
        syncBtn.addEventListener('click', async () => {
            const wrap = document.getElementById('dll-sync-progress-wrap');
            const fill = document.getElementById('dll-sync-fill');
            const pctEl = document.getElementById('dll-sync-pct');
            const stEl = document.getElementById('dll-sync-status');
            if (wrap) wrap.style.display = 'block';
            syncBtn.disabled = true;
            let offset = 0;
            let updatedTotal = 0;
            while (true) {
                try {
                    const r = await fetch(`${base}/admin/sync-points-chunk`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrfToken || '' },
                        body: JSON.stringify({ offset }),
                    });
                    const d = await r.json();
                    if (!r.ok || !d.ok) break;
                    updatedTotal += Number(d.updated || 0);
                    const total = Math.max(1, Number(d.total || 1));
                    const pct = Math.min(100, Math.round((Number(d.next_offset || total) / total) * 100));
                    if (fill) fill.style.width = `${pct}%`;
                    if (pctEl) pctEl.textContent = `${pct}%`;
                    if (stEl) stEl.textContent = `Synced ${d.next_offset}/${d.total} (${updatedTotal} updated)`;
                    if (d.done) break;
                    offset = Number(d.next_offset || 0);
                } catch { break; }
            }
            syncBtn.disabled = false;
            if (window.DLLToast) window.DLLToast(`Points sync complete (${updatedTotal} updated)`, 'success');
        });
    }

    // 2. Live Banner Preview inside Admin Level Editor (5.4)
    const bUrl = document.getElementById('adm-burl');
    const bPos = document.getElementById('adm-bpos');
    const lName = document.getElementById('adm-lname');
    const prevImg = document.getElementById('dll-banner-preview-img');
    const prevTitle = document.getElementById('dll-banner-preview-title');
    function updatePreview() {
        if (prevImg && bUrl) {
            const src = bUrl.value.trim();
            prevImg.src = src;
            prevImg.style.opacity = src ? '0.6' : '0';
            if (bPos) prevImg.style.objectPosition = bPos.value.trim() || 'center';
        }
        if (prevTitle && lName) prevTitle.textContent = lName.value.trim() || 'Banner Preview';
    }
    if (bUrl) bUrl.addEventListener('input', updatePreview);
    if (bPos) bPos.addEventListener('input', updatePreview);
    if (lName) lName.addEventListener('input', updatePreview);

    // 4. Drag-and-Drop Atomic Level Reordering (4.6)
    const listEl = document.getElementById('dll-drag-levels');
    const saveOrderBtn = document.getElementById('dll-save-order-btn');
    if (listEl && saveOrderBtn) {
        let dragged = null;
        listEl.querySelectorAll('.dll-drag-item').forEach((item) => {
            item.addEventListener('dragstart', () => { dragged = item; item.classList.add('is-dragging'); });
            item.addEventListener('dragend', () => { item.classList.remove('is-dragging'); dragged = null; });
            item.addEventListener('dragover', (e) => {
                e.preventDefault();
                if (!dragged || dragged === item) return;
                const rect = item.getBoundingClientRect();
                const after = (e.clientY - rect.top) > rect.height / 2;
                listEl.insertBefore(dragged, after ? item.nextSibling : item);
                saveOrderBtn.style.display = 'inline-flex';
            });
        });

        saveOrderBtn.addEventListener('click', async () => {
            const ids = [...listEl.querySelectorAll('.dll-drag-item')].map((el) => Number(el.dataset.levelId));
            saveOrderBtn.disabled = true;
            try {
                const r = await fetch(`${base}/admin/levels/reorder`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrfToken || '' },
                    body: JSON.stringify({ ids }),
                });
                const d = await r.json();
                if (r.ok && d.ok) {
                    if (window.DLLToast) window.DLLToast(`Order saved (${d.moved} moved)!`, 'success');
                    setTimeout(() => window.location.reload(), 600);
                }
            } catch {}
            saveOrderBtn.disabled = false;
        });
    }
})();
</script>
