<?php
declare(strict_types=1);

use App\Services\ScoringService;

$activeType = (string) ($activeType ?? 'completion');
$demons = (array) ($demons ?? []);
$recent = (array) ($recentSubmissions ?? []);
$listPctMax = ScoringService::listPercentMaxRank();
?>
<section class="dll-card dll-hero">
    <h1><?= e(__('submit.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('submit.subtitle')) ?></p>
</section>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<div class="dll-tabs">
    <a class="dll-tab-btn <?= $activeType === 'completion' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=completion')) ?>">
        <?= icon('trophy', 15) ?> <?= e(__('submit.tab_record')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeType === 'demon' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=demon')) ?>">
        <?= icon('plus', 15) ?> <?= e(__('submit.tab_level')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeType === 'upcoming' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=upcoming')) ?>">
        <?= icon('flame', 15) ?> <?= e(__('submit.tab_upcoming')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeType === 'pack' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=pack')) ?>">
        <?= icon('package', 15) ?> <?= e(__('submit.tab_pack')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeType === 'opinion' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=opinion')) ?>">
        <?= icon('message', 15) ?> <?= e(__('submit.tab_opinion')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeType === 'idea' ? 'is-active' : '' ?>" href="<?= e(url('submit?type=idea')) ?>">
        <?= icon('sparkles', 15) ?> <?= e(__('submit.tab_idea')) ?>
    </a>
</div>

<div class="dll-grid dll-grid-2">
    <section class="dll-card">
        <?php if (empty($user)): ?>
            <p class="dll-muted"><?= e(__('submit.login_prompt')) ?></p>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('login?next=' . rawurlencode(url('submit?type=' . $activeType)))) ?>">
                <?= e(__('nav.login')) ?>
            </a>

        <?php elseif ($activeType === 'completion'): ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="completion">

                <div class="dll-field">
                    <label for="sub-demon"><?= e(__('submit.level_label')) ?></label>
                    <select id="sub-demon" name="demon_id" class="dll-select" required>
                        <option value=""><?= e(__('submit.select_level')) ?></option>
                        <?php foreach ($demons as $d): ?>
                            <?php $sel = ($preselectedDemon !== '' && strcasecmp((string) $d['name'], $preselectedDemon) === 0); ?>
                            <option value="<?= (int) $d['id'] ?>" <?= $sel ? 'selected' : '' ?>>
                                #<?= (int) $d['position'] ?> <?= e((string) $d['name']) ?> (<?= (int) $d['position'] > $listPctMax ? '100%' : (int) $d['requirement'] . '%+' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="dll-field">
                    <label for="sub-prog"><?= e(__('submit.progress_label')) ?></label>
                    <input id="sub-prog" type="number" name="progress" min="1" max="100" value="<?= (int) ($prefillProgress ?? 100) ?>" class="dll-input" required>
                </div>

                <div class="dll-field">
                    <label for="sub-vid"><?= e(__('submit.video_url')) ?></label>
                    <input id="sub-vid" type="url" name="video_url" class="dll-input" required placeholder="https://youtube.com/watch?v=..." value="<?= e((string) ($prefillVideo ?? '')) ?>">
                </div>

                <div class="dll-field">
                    <label for="sub-raw"><?= e(__('submit.raw_footage_url')) ?></label>
                    <input id="sub-raw" type="url" name="raw_footage_url" class="dll-input" placeholder="https://drive.google.com/...">
                </div>

                <div class="dll-field">
                    <label for="sub-notes"><?= e(__('submit.notes')) ?></label>
                    <textarea id="sub-notes" name="notes" rows="3" maxlength="1000" class="dll-input"></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>

        <?php elseif ($activeType === 'demon'): ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="demon">

                <div class="dll-field">
                    <label for="sub-gdid"><?= e(__('level.id')) ?></label>
                    <input id="sub-gdid" type="text" name="level_id" class="dll-input" placeholder="e.g. 86407629">
                </div>

                <div class="dll-field">
                    <label for="sub-lname"><?= e(__('submit.level_name')) ?></label>
                    <input id="sub-lname" type="text" name="demon_name" class="dll-input" required maxlength="120">
                </div>

                <div class="dll-grid dll-grid-2">
                    <div class="dll-field">
                        <label for="sub-pub"><?= e(__('submit.publisher')) ?></label>
                        <input id="sub-pub" type="text" name="publisher" class="dll-input" required maxlength="120">
                    </div>
                    <div class="dll-field">
                        <label for="sub-creators"><?= e(__('submit.creators_comma')) ?></label>
                        <input id="sub-creators" type="text" name="creators" class="dll-input" maxlength="255" placeholder="Creator1, Creator2, Creator3">
                    </div>
                </div>

                <div class="dll-field">
                    <label for="sub-diff"><?= e(__('submit.difficulty')) ?></label>
                    <input id="sub-diff" type="text" name="difficulty" class="dll-input" value="Extreme Demon" maxlength="50">
                </div>

                <div class="dll-field">
                    <label for="sub-lvid"><?= e(__('submit.video_url')) ?></label>
                    <input id="sub-lvid" type="url" name="video_url" class="dll-input" required placeholder="https://youtube.com/watch?v=...">
                </div>

                <div class="dll-field">
                    <label for="sub-lnotes"><?= e(__('submit.notes')) ?></label>
                    <textarea id="sub-lnotes" name="notes" rows="3" maxlength="1000" class="dll-input"></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>

        <?php elseif ($activeType === 'upcoming'): ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="upcoming">

                <div class="dll-field">
                    <label for="sub-up-name"><?= e(__('submit.level_name')) ?></label>
                    <input id="sub-up-name" type="text" name="demon_name" class="dll-input" required maxlength="120" placeholder="e.g. Grief">
                </div>

                <div class="dll-grid dll-grid-2">
                    <div class="dll-field">
                        <label for="sub-up-cr"><?= e(__('level.creators')) ?></label>
                        <input id="sub-up-cr" type="text" name="creators" class="dll-input" maxlength="200" placeholder="Host &amp; more">
                    </div>
                    <div class="dll-field">
                        <label for="sub-up-ver"><?= e(__('level.verifier')) ?></label>
                        <input id="sub-up-ver" type="text" name="verifier" class="dll-input" maxlength="100" placeholder="Verifier or TBA">
                    </div>
                </div>

                <div class="dll-grid dll-grid-3">
                    <div class="dll-field">
                        <label for="sub-up-wr">WR %</label>
                        <input id="sub-up-wr" type="number" name="wr_percent" min="0" max="100" value="0" class="dll-input">
                    </div>
                    <div class="dll-field">
                        <label for="sub-up-wrh"><?= e(__('submit.wr_holder')) ?></label>
                        <input id="sub-up-wrh" type="text" name="wr_holder" class="dll-input" maxlength="100">
                    </div>
                    <div class="dll-field">
                        <label for="sub-up-exp"><?= e(__('pending.expected_rank')) ?></label>
                        <input id="sub-up-exp" type="text" name="expected_rank" class="dll-input" placeholder="Top 1 / Main">
                    </div>
                </div>

                <div class="dll-field">
                    <label for="sub-up-st"><?= e(__('upcoming.status_label')) ?></label>
                    <select id="sub-up-st" name="upcoming_status" class="dll-select">
                        <option value="verifying"><?= e(__('upcoming.status_verifying')) ?></option>
                        <option value="decorating"><?= e(__('upcoming.status_decorating')) ?></option>
                        <option value="open_verification"><?= e(__('upcoming.status_open_verification')) ?></option>
                        <option value="verified_soon"><?= e(__('upcoming.status_verified_soon')) ?></option>
                    </select>
                </div>

                <div class="dll-field">
                    <label for="sub-up-vid"><?= e(__('submit.video_url')) ?></label>
                    <input id="sub-up-vid" type="url" name="video_url" class="dll-input" required placeholder="https://youtube.com/watch?v=...">
                </div>

                <div class="dll-field">
                    <label for="sub-up-notes"><?= e(__('submit.notes')) ?></label>
                    <textarea id="sub-up-notes" name="notes" rows="3" maxlength="1000" class="dll-input"></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>

        <?php elseif ($activeType === 'pack'): ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="pack">

                <div class="dll-field">
                    <label for="sub-pk-name"><?= e(__('submit.pack_name')) ?></label>
                    <input id="sub-pk-name" type="text" name="pack_name" class="dll-input" required maxlength="120">
                </div>

                <div class="dll-field">
                    <label for="sub-pk-col"><?= e(__('clans.color_label')) ?></label>
                    <input id="sub-pk-col" type="color" name="color" value="#6366f1" style="height: 40px; width: 100%; border-radius: 8px; border: 1px solid var(--input-border); background: transparent;">
                </div>

                <?php if ($demons !== []): ?>
                    <div class="dll-field">
                        <label><?= e(__('submit.pack_select_levels')) ?></label>
                        <div style="display: grid; gap: 6px; max-height: 220px; overflow-y: auto; padding: 10px; border: 1px solid var(--card-border); border-radius: 10px; background: var(--input-bg);">
                            <?php foreach ($demons as $d): ?>
                                <label style="display: flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                                    <input type="checkbox" name="demon_ids[]" value="<?= (int) $d['id'] ?>">
                                    <span><strong>#<?= (int) $d['position'] ?></strong> <?= e((string) $d['name']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="dll-field">
                    <label for="sub-pk-txt"><?= e(__('submit.pack_levels_text')) ?></label>
                    <input id="sub-pk-txt" type="text" name="pack_levels_text" class="dll-input" placeholder="Tidal Wave, Acheron, Avernus">
                </div>

                <div class="dll-field">
                    <label for="sub-pk-notes"><?= e(__('submit.pack_desc')) ?></label>
                    <textarea id="sub-pk-notes" name="notes" rows="3" maxlength="1000" class="dll-input"></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>

        <?php elseif ($activeType === 'opinion'): ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="opinion">

                <div class="dll-field">
                    <label for="sub-op-demon"><?= e(__('submit.level_label')) ?></label>
                    <select id="sub-op-demon" name="demon_id" class="dll-select" required>
                        <option value=""><?= e(__('submit.select_level')) ?></option>
                        <?php foreach ($demons as $d): ?>
                            <option value="<?= (int) $d['id'] ?>">#<?= (int) $d['position'] ?> <?= e((string) $d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="dll-grid dll-grid-2">
                    <div class="dll-field">
                        <label for="sub-op-place"><?= e(__('submit.opinion_placement')) ?></label>
                        <input id="sub-op-place" type="text" name="proposed_placement" class="dll-input" required maxlength="120" placeholder="#5 / Above Avernus">
                    </div>
                    <div class="dll-field">
                        <label for="sub-op-prog"><?= e(__('submit.opinion_progress')) ?></label>
                        <input id="sub-op-prog" type="number" name="progress" min="0" max="100" value="100" class="dll-input">
                    </div>
                </div>

                <div class="dll-field">
                    <label for="sub-op-vid"><?= e(__('submit.opinion_proof_opt')) ?></label>
                    <input id="sub-op-vid" type="url" name="video_url" class="dll-input" placeholder="https://youtube.com/watch?v=...">
                </div>

                <div class="dll-field">
                    <label for="sub-op-notes"><?= e(__('submit.opinion_reasoning')) ?></label>
                    <textarea id="sub-op-notes" name="notes" rows="4" maxlength="2000" class="dll-input" required></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>

        <?php else: ?>
            <form method="post" action="<?= e(url('submit')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="idea">

                <div class="dll-field">
                    <label for="sub-id-title"><?= e(__('submit.idea_title')) ?></label>
                    <input id="sub-id-title" type="text" name="idea_title" class="dll-input" required maxlength="120">
                </div>

                <div class="dll-field">
                    <label for="sub-id-cat"><?= e(__('submit.idea_category')) ?></label>
                    <input id="sub-id-cat" type="text" name="idea_category" class="dll-input" maxlength="60" placeholder="<?= e(__('submit.idea_category_ph')) ?>">
                </div>

                <div class="dll-field">
                    <label for="sub-id-desc"><?= e(__('submit.idea_desc')) ?></label>
                    <textarea id="sub-id-desc" name="notes" rows="5" maxlength="2000" class="dll-input" required></textarea>
                </div>

                <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('submit.submit_btn')) ?></button>
            </form>
        <?php endif; ?>
    </section>

    <section class="dll-card" style="align-self: start;">
        <h2 style="margin-top: 0;"><?= e(__('submit.recent_title')) ?></h2>
        <?php if ($recent === []): ?>
            <p class="dll-muted"><?= e(__('submit.no_recent')) ?></p>
        <?php else: ?>
            <ul class="dll-kv-list">
                <?php foreach ($recent as $sub): ?>
                    <?php
                    $st = (string) ($sub['status'] ?? 'pending');
                    $pillClass = $st === 'approved' ? 'is-success' : ($st === 'rejected' ? '' : 'is-warn');
                    ?>
                    <li class="dll-kv-item">
                        <div>
                            <span class="dll-pill" style="margin-right: 5px; font-size: 0.7rem;"><?= e(strtoupper((string) ($sub['type'] ?? 'completion'))) ?></span>
                            <strong><?= e((string) $sub['demon_name']) ?></strong>
                            <?php if (!empty($sub['progress'])): ?>
                                <span class="dll-muted"> · <?= (int) $sub['progress'] ?>%</span>
                            <?php endif; ?>
                            <?php if (!empty($sub['review_note'])): ?>
                                <div class="dll-muted" style="font-size: 0.78rem;"><?= e((string) $sub['review_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="dll-pill <?= $pillClass ?>"><?= e(__('submit.status_' . $st)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
