<?php
declare(strict_types=1);

use App\Core\Session;

$data = (array) ($todoData ?? []);
$items = (array) ($data['items'] ?? []);
$available = (array) ($data['available_demons'] ?? []);
$isLoggedIn = Session::userId() !== null;
$isDemo = !empty($isDemo);
?>

<section class="dll-card dll-hero">
    <h1 style="margin: 0 0 6px;"><?= icon('bookmark', 24) ?> <?= e(__('todo.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 70ch;"><?= e(__('todo.subtitle')) ?></p>
</section>

<!-- Live Projected Score Summary -->
<div class="dll-grid dll-grid-3" style="margin-bottom: 18px;">
    <section class="dll-card" style="text-align: center;">
        <small class="dll-muted"><?= e(__('todo.current_pts')) ?></small>
        <div style="font-size: 1.5rem; font-weight: 900; margin-top: 4px;"><?= e(number_format((float) ($data['current_points'] ?? 0), 2)) ?> pts</div>
    </section>
    <section class="dll-card" style="text-align: center; border-color: var(--accent);">
        <small class="dll-muted"><?= e(__('todo.gain_pts')) ?></small>
        <div style="font-size: 1.5rem; font-weight: 900; color: var(--success); margin-top: 4px;">+<?= e(number_format((float) ($data['added_points'] ?? 0), 2)) ?> pts</div>
    </section>
    <section class="dll-card" style="text-align: center;">
        <small class="dll-muted"><?= e(__('todo.projected_total')) ?></small>
        <div style="font-size: 1.5rem; font-weight: 900; color: var(--accent); margin-top: 4px;">
            <?= e(number_format((float) ($data['projected_points'] ?? 0), 2)) ?> pts
            <?php if (!empty($data['projected_rank'])): ?>
                <span class="dll-pill" style="font-size: 0.78rem; vertical-align: middle;">#<?= (int) $data['projected_rank'] ?></span>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="dll-detail-columns">
    <section class="dll-card">
        <h2 style="margin: 0 0 14px;"><?= e(__('todo.queue_heading')) ?> (<?= count($items) ?>)</h2>
        <?php if (!$isLoggedIn && !$isDemo): ?>
            <p class="dll-muted"><?= e(__('todo.login_required')) ?></p>
            <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('login')) ?>"><?= icon('log-in', 14) ?> <?= e(__('nav.login')) ?></a>
        <?php elseif ($items === []): ?>
            <p class="dll-muted"><?= e(__('todo.empty')) ?></p>
        <?php else: ?>
            <div class="dll-records-list">
                <?php foreach ($items as $idx => $it): ?>
                    <div class="dll-record-row">
                        <div class="dll-record-left">
                            <span class="dll-pill" style="font-weight: 800;">#<?= $idx + 1 ?></span>
                            <a href="<?= e((string) $it['url']) ?>" class="dll-record-player">
                                #<?= (int) $it['position'] ?> <?= e((string) $it['name']) ?>
                            </a>
                            <?php if (!empty($it['already_beaten'])): ?>
                                <span class="dll-pill is-success"><?= icon('check', 12) ?> 100%</span>
                            <?php else: ?>
                                <span class="dll-pill" style="color: var(--success);">+<?= e(number_format((float) $it['gain_points'], 2)) ?> pts</span>
                            <?php endif; ?>
                        </div>
                        <?php if ($isLoggedIn && !$isDemo): ?>
                            <div class="dll-record-right">
                                <form method="post" action="<?= e(url('todo/action')) ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="act" value="up">
                                    <input type="hidden" name="demon_id" value="<?= (int) $it['demon_id'] ?>">
                                    <button type="submit" class="dll-btn dll-btn-sm" title="Up"><?= icon('arrow-up', 13) ?></button>
                                </form>
                                <form method="post" action="<?= e(url('todo/action')) ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="act" value="down">
                                    <input type="hidden" name="demon_id" value="<?= (int) $it['demon_id'] ?>">
                                    <button type="submit" class="dll-btn dll-btn-sm" title="Down"><?= icon('arrow-down', 13) ?></button>
                                </form>
                                <form method="post" action="<?= e(url('todo/action')) ?>" style="display: inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="act" value="remove">
                                    <input type="hidden" name="demon_id" value="<?= (int) $it['demon_id'] ?>">
                                    <button type="submit" class="dll-btn dll-btn-sm" title="Remove"><?= icon('trash', 13) ?></button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($isLoggedIn && !$isDemo): ?>
        <aside class="dll-card" style="align-self: start;">
            <h3 style="margin-top: 0;"><?= icon('plus', 16) ?> <?= e(__('todo.add_level')) ?></h3>
            <form method="post" action="<?= e(url('todo/action')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="act" value="add">
                <div class="dll-field">
                    <label for="todo-demon"><?= e(__('submit.level')) ?></label>
                    <select id="todo-demon" name="demon_id" class="dll-select" required>
                        <option value="">—</option>
                        <?php foreach ($available as $d): ?>
                            <option value="<?= (int) $d['id'] ?>">#<?= (int) $d['position'] ?> <?= e((string) $d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="dll-field">
                    <label for="todo-note"><?= e(__('custom_lists.note_label')) ?></label>
                    <input id="todo-note" type="text" name="note" class="dll-input" maxlength="255" placeholder="Goal / target date...">
                </div>
                <button type="submit" class="dll-btn dll-btn-primary"><?= icon('bookmark', 14) ?> <?= e(__('todo.add_btn')) ?></button>
            </form>
        </aside>
    <?php endif; ?>
</div>
