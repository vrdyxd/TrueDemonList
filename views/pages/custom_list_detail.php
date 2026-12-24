<?php
declare(strict_types=1);

use App\Core\View;

$slug = (string) $list['slug'];
$actionUrl = url('lists/' . rawurlencode($slug) . '/action');
$isOwner = !empty($list['is_owner']);
$levels = (array) ($list['levels'] ?? []);
$available = (array) ($list['available_demons'] ?? []);
$isDemo = !empty($isDemo);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('lists?demo=1')) ?>"><?= icon('chevron-left', 14) ?> <?= e(__('nav.custom_lists')) ?></a>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<section class="dll-card dll-hero">
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 10px;">
        <span class="dll-badge"><?= e(strtoupper((string) $list['visibility'])) ?></span>
        <span class="dll-pill"><?= e(__('custom_lists.no_points_notice')) ?></span>
    </div>
    <h1 style="margin: 0 0 8px;"><?= e((string) $list['title']) ?></h1>
    <p class="dll-muted" style="margin: 0;">
        <?= e(__('custom_lists.by_owner', ['owner' => (string) $list['owner_name']])) ?> · <?= count($levels) ?> levels
    </p>
    <?php if (!empty($list['description'])): ?>
        <p class="dll-muted" style="margin: 10px 0 0; max-width: 72ch;"><?= e((string) $list['description']) ?></p>
    <?php endif; ?>
</section>

<div class="<?= $isOwner ? 'dll-detail-columns' : '' ?>">
    <section>
        <?php if ($levels === []): ?>
            <div class="dll-card dll-empty-state">
                <p class="dll-muted"><?= e(__('custom_lists.empty_levels')) ?></p>
            </div>
        <?php else: ?>
            <div class="dll-levels-container" data-view="compact">
                <?php foreach ($levels as $lv): ?>
                    <?php
                    $hasAnim = !empty($lv['banner']['is_animated']);
                    $isCustom = !empty($lv['is_custom']);
                    $entryId = (int) ($lv['entry_id'] ?? 0);
                    ?>
                    <article class="dll-level-card <?= $hasAnim ? 'has-animated-banner' : '' ?>" data-banner-card>
                        <div class="dll-level-body">
                            <?= View::renderPartial('partials/level_banner', ['banner' => $lv['banner'] ?? [], 'showBadge' => false]) ?>
                            <div class="dll-level-main">
                                <span class="dll-inline-rank">#<?= (int) $lv['custom_position'] ?></span>
                                <h2 class="dll-level-title">
                                    <?php if ($isCustom && (!empty($lv['video_url']))): ?>
                                        <a href="<?= e((string) $lv['video_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) $lv['name']) ?></a>
                                    <?php elseif ($isCustom): ?>
                                        <span><?= e((string) $lv['name']) ?></span>
                                    <?php else: ?>
                                        <a href="<?= e((string) $lv['official_url']) ?>"><?= e((string) $lv['name']) ?></a>
                                    <?php endif; ?>
                                </h2>
                                <?php if ($isCustom): ?>
                                    <span class="dll-pill"><?= e(__('custom_lists.custom_badge')) ?></span>
                                    <?php if (!empty($lv['publisher'])): ?>
                                        <span class="dll-muted" style="font-size: 0.82rem;">by <?= e((string) $lv['publisher']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($lv['level_id'])): ?>
                                        <button type="button" class="dll-copy-btn" data-copy-text="<?= e((string) $lv['level_id']) ?>" title="Copy ID"><?= icon('copy', 12) ?> <?= e((string) $lv['level_id']) ?></button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="dll-pill"><?= e(__('custom_lists.official_rank', ['rank' => (int) $lv['official_rank']])) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($lv['note'])): ?>
                                    <span class="dll-muted" style="font-size: 0.82rem;">· <?= e((string) $lv['note']) ?></span>
                                <?php endif; ?>
                            </div>

                            <?php if ($isOwner): ?>
                                <div class="dll-level-aside" style="flex-direction: row; gap: 5px;">
                                    <form method="post" action="<?= e($actionUrl) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="act" value="move_up">
                                        <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                                        <input type="hidden" name="demon_id" value="<?= (int) ($lv['demon_id'] ?? 0) ?>">
                                        <button type="submit" class="dll-btn dll-btn-sm" title="Up"><?= icon('arrow-up', 13) ?></button>
                                    </form>
                                    <form method="post" action="<?= e($actionUrl) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="act" value="move_down">
                                        <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                                        <input type="hidden" name="demon_id" value="<?= (int) ($lv['demon_id'] ?? 0) ?>">
                                        <button type="submit" class="dll-btn dll-btn-sm" title="Down"><?= icon('arrow-down', 13) ?></button>
                                    </form>
                                    <form method="post" action="<?= e($actionUrl) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="act" value="remove">
                                        <input type="hidden" name="entry_id" value="<?= $entryId ?>">
                                        <input type="hidden" name="demon_id" value="<?= (int) ($lv['demon_id'] ?? 0) ?>">
                                        <button type="submit" class="dll-btn dll-btn-sm" title="Remove"><?= icon('x', 13) ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($isOwner): ?>
        <aside class="dll-card" style="align-self: start;">
            <h2 style="margin-top: 0;"><?= icon('plus', 17) ?> <?= e(__('custom_lists.add_custom_title')) ?></h2>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 20px;">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="add_custom">
                <div class="dll-field">
                    <label for="cl-cname"><?= e(__('submit.level_name')) ?> *</label>
                    <input id="cl-cname" type="text" name="custom_name" class="dll-input" required maxlength="120" placeholder="e.g. My Challenge">
                </div>
                <div class="dll-field">
                    <label for="cl-ccr"><?= e(__('level.creators')) ?></label>
                    <input id="cl-ccr" type="text" name="custom_creator" class="dll-input" maxlength="120" placeholder="Creator">
                </div>
                <div class="dll-grid dll-grid-2">
                    <div class="dll-field">
                        <label for="cl-cid">GD Level ID</label>
                        <input id="cl-cid" type="text" name="custom_level_id" class="dll-input" maxlength="32" placeholder="12345678">
                    </div>
                    <div class="dll-field">
                        <label for="cl-cvid"><?= e(__('submit.video_url')) ?></label>
                        <input id="cl-cvid" type="url" name="custom_video_url" class="dll-input" maxlength="255" placeholder="https://youtu.be/...">
                    </div>
                </div>
                <div class="dll-field">
                    <label for="cl-cnote"><?= e(__('custom_lists.note_label')) ?></label>
                    <input id="cl-cnote" type="text" name="note" class="dll-input" maxlength="255">
                </div>
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= icon('plus', 13) ?> <?= e(__('custom_lists.add_custom_btn')) ?></button>
            </form>

            <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 18px 0;">

            <h3 style="margin-top: 0;"><?= icon('list', 16) ?> <?= e(__('custom_lists.import_title')) ?></h3>
            <p class="dll-notice" style="margin: 0 0 10px;"><?= e(__('custom_lists.import_select_hint')) ?></p>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 22px;">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="import">
                <select name="demon_ids[]" multiple size="6" class="dll-select" required>
                    <?php foreach ($available as $d): ?>
                        <option value="<?= (int) $d['id'] ?>">#<?= (int) $d['position'] ?> <?= e((string) $d['name']) ?> (<?= e((string) $d['publisher']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="dll-field">
                    <label for="cl-note"><?= e(__('custom_lists.note_label')) ?></label>
                    <input id="cl-note" type="text" name="note" class="dll-input" maxlength="255">
                </div>
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('custom_lists.import_btn')) ?></button>
            </form>

            <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 18px 0;">

            <h3 style="margin-top: 0;"><?= icon('settings', 16) ?> <?= e(__('custom_lists.settings_title')) ?></h3>
            <form method="post" action="<?= e($actionUrl) ?>" class="dll-form-stack" style="margin-bottom: 14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="update_meta">
                <input type="text" name="title" class="dll-input" value="<?= e((string) $list['title']) ?>" required maxlength="120">
                <select name="visibility" class="dll-select">
                    <option value="public" <?= $list['visibility'] === 'public' ? 'selected' : '' ?>><?= e(__('custom_lists.vis_public')) ?></option>
                    <option value="unlisted" <?= $list['visibility'] === 'unlisted' ? 'selected' : '' ?>><?= e(__('custom_lists.vis_unlisted')) ?></option>
                </select>
                <textarea name="description" rows="2" class="dll-input"><?= e((string) ($list['description'] ?? '')) ?></textarea>
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('common.save')) ?></button>
            </form>

            <form method="post" action="<?= e($actionUrl) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="delete">
                <button type="submit" class="dll-btn dll-btn-sm" style="color: var(--danger); border-color: rgba(239,68,68,0.4);">
                    <?= icon('trash', 13) ?> <?= e(__('custom_lists.delete_list')) ?>
                </button>
            </form>
        </aside>
    <?php endif; ?>
</div>
