<?php
declare(strict_types=1);

$selectedRole = (string) ($selectedRole ?? 'list_helper');
$myApps = (array) ($myApplications ?? []);
$roles = [
    'list_helper' => [
        'icon' => 'check',
        'title' => __('apply.role_helper'),
        'desc' => __('apply.role_helper_desc'),
    ],
    'list_editor' => [
        'icon' => 'list',
        'title' => __('apply.role_editor'),
        'desc' => __('apply.role_editor_desc'),
    ],
    'exposer' => [
        'icon' => 'shield',
        'title' => __('apply.role_exposer'),
        'desc' => __('apply.role_exposer_desc'),
    ],
];
?>

<section class="dll-card dll-hero">
    <span class="dll-badge"><?= icon('inbox', 13) ?> <?= e(__('nav.info')) ?></span>
    <h1 style="margin: 10px 0 6px;"><?= icon('users', 24) ?> <?= e(__('apply.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('apply.subtitle')) ?></p>
</section>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<!-- Interactive Role Selection Cards (directly sets role without duplicate dropdown) -->
<div class="dll-grid dll-grid-3" style="margin-bottom: 18px;">
    <?php foreach ($roles as $rKey => $rInfo): ?>
        <?php $isAct = $selectedRole === $rKey; ?>
        <button
            type="button"
            class="dll-card"
            data-apply-role="<?= e($rKey) ?>"
            aria-pressed="<?= $isAct ? 'true' : 'false' ?>"
            style="text-align: left; cursor: pointer; border-color: <?= $isAct ? 'var(--accent)' : 'var(--card-border)' ?>; background: <?= $isAct ? 'var(--accent-soft)' : 'var(--card-bg)' ?>;"
        >
            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px;">
                <span style="display: inline-flex; align-items: center; gap: 8px; color: var(--accent);">
                    <?= icon($rInfo['icon'], 18) ?>
                    <strong style="font-size: 1rem; color: var(--text);"><?= e($rInfo['title']) ?></strong>
                </span>
                <span class="dll-pill is-success" data-role-check style="display: <?= $isAct ? 'inline-flex' : 'none' ?>;"><?= icon('check', 12) ?></span>
            </div>
            <p class="dll-muted" style="margin: 0; font-size: 0.85rem; line-height: 1.5;"><?= e($rInfo['desc']) ?></p>
        </button>
    <?php endforeach; ?>
</div>

<div class="dll-grid dll-grid-2">
    <section class="dll-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; flex-wrap: wrap;">
            <h2 style="margin: 0;"><?= e(__('apply.form_title')) ?></h2>
            <span class="dll-badge" id="dll-apply-active-badge"><?= e($roles[$selectedRole]['title'] ?? 'List Helper') ?></span>
        </div>

        <form method="post" action="<?= e(url('apply')) ?>" class="dll-form-stack">
            <?= csrf_field() ?>
            <input type="hidden" id="app-role" name="role_applied" value="<?= e($selectedRole) ?>">

            <?php if (empty($user)): ?>
                <div class="dll-field">
                    <label for="app-uname"><?= e(__('auth.username')) ?> *</label>
                    <input id="app-uname" type="text" name="username" class="dll-input" required maxlength="64" placeholder="GD / site nickname">
                </div>
            <?php endif; ?>

            <div class="dll-grid dll-grid-2">
                <div class="dll-field">
                    <label for="app-dc">Discord (<?= e(__('apply.one_social_hint')) ?>)</label>
                    <input id="app-dc" type="text" name="discord_handle" class="dll-input" maxlength="80" placeholder="@username" value="<?= e((string) ($user['contact_discord'] ?? $user['discord_username'] ?? '')) ?>">
                </div>
                <div class="dll-field">
                    <label for="app-tg">Telegram (<?= e(__('apply.one_social_hint')) ?>)</label>
                    <input id="app-tg" type="text" name="telegram_handle" class="dll-input" maxlength="80" placeholder="@username" value="<?= e((string) ($user['contact_telegram'] ?? $user['telegram_username'] ?? '')) ?>">
                </div>
            </div>

            <div class="dll-grid dll-grid-2">
                <div class="dll-field">
                    <label for="app-atz"><?= e(__('apply.age_tz')) ?></label>
                    <input id="app-atz" type="text" name="age_timezone" class="dll-input" maxlength="80" placeholder="18 / UTC+3">
                </div>
                <div class="dll-field">
                    <label for="app-hrd"><?= e(__('apply.hardest')) ?></label>
                    <input id="app-hrd" type="text" name="hardest_demon" class="dll-input" maxlength="120" placeholder="e.g. Bloodlust">
                </div>
            </div>

            <!-- Role-Specific Questions: LIST HELPER -->
            <div class="dll-form-stack" data-role-questions="list_helper" style="display: <?= $selectedRole === 'list_helper' ? 'grid' : 'none' ?>;">
                <div class="dll-field">
                    <label for="q-hlp-1"><?= e(__('apply.q_helper_1')) ?> *</label>
                    <textarea id="q-hlp-1" name="q_helper_raw" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_helper_1_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-hlp-2"><?= e(__('apply.q_helper_2')) ?> *</label>
                    <textarea id="q-hlp-2" name="q_helper_mods" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_helper_2_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-hlp-3"><?= e(__('apply.q_helper_3')) ?> *</label>
                    <textarea id="q-hlp-3" name="q_helper_volume" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_helper_3_ph')) ?>"></textarea>
                </div>
            </div>

            <!-- Role-Specific Questions: LIST EDITOR -->
            <div class="dll-form-stack" data-role-questions="list_editor" style="display: <?= $selectedRole === 'list_editor' ? 'grid' : 'none' ?>;">
                <div class="dll-field">
                    <label for="q-ed-1"><?= e(__('apply.q_editor_1')) ?> *</label>
                    <textarea id="q-ed-1" name="q_editor_exp" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_editor_1_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-ed-2"><?= e(__('apply.q_editor_2')) ?> *</label>
                    <textarea id="q-ed-2" name="q_editor_placement" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_editor_2_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-ed-3"><?= e(__('apply.q_editor_3')) ?> *</label>
                    <textarea id="q-ed-3" name="q_editor_activity" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_editor_3_ph')) ?>"></textarea>
                </div>
            </div>

            <!-- Role-Specific Questions: EXPOSER -->
            <div class="dll-form-stack" data-role-questions="exposer" style="display: <?= $selectedRole === 'exposer' ? 'grid' : 'none' ?>;">
                <div class="dll-field">
                    <label for="q-ex-1"><?= e(__('apply.q_exposer_1')) ?> *</label>
                    <textarea id="q-ex-1" name="q_exposer_methods" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_exposer_1_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-ex-2"><?= e(__('apply.q_exposer_2')) ?> *</label>
                    <textarea id="q-ex-2" name="q_exposer_tools" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_exposer_2_ph')) ?>"></textarea>
                </div>
                <div class="dll-field">
                    <label for="q-ex-3"><?= e(__('apply.q_exposer_3')) ?> *</label>
                    <textarea id="q-ex-3" name="q_exposer_cases" rows="3" maxlength="2000" class="dll-input" required placeholder="<?= e(__('apply.q_exposer_3_ph')) ?>"></textarea>
                </div>
            </div>

            <button type="submit" class="dll-btn dll-btn-primary"><?= icon('send', 15) ?> <?= e(__('apply.submit_btn')) ?></button>
        </form>
    </section>

    <section class="dll-card" style="align-self: start;">
        <h2 style="margin-top: 0;"><?= e(__('apply.my_apps_title')) ?></h2>
        <?php if (empty($user)): ?>
            <p class="dll-muted"><?= e(__('apply.guest_hint')) ?></p>
        <?php elseif ($myApps === []): ?>
            <p class="dll-muted"><?= e(__('apply.no_apps')) ?></p>
        <?php else: ?>
            <ul class="dll-kv-list" style="margin: 0;">
                <?php foreach ($myApps as $a): ?>
                    <?php
                    $st = (string) ($a['status'] ?? 'pending');
                    $pillCls = $st === 'approved' ? 'is-success' : ($st === 'rejected' ? '' : 'is-warn');
                    $rLabel = match ((string) $a['role_applied']) {
                        'list_editor' => __('apply.role_editor'),
                        'exposer' => __('apply.role_exposer'),
                        default => __('apply.role_helper'),
                    };
                    ?>
                    <li class="dll-kv-item">
                        <div>
                            <strong><?= e($rLabel) ?></strong>
                            <div class="dll-muted" style="font-size: 0.78rem;"><?= e(substr((string) $a['created_at'], 0, 10)) ?></div>
                            <?php if (!empty($a['review_note'])): ?>
                                <div class="dll-muted" style="font-size: 0.78rem;"><?= e((string) $a['review_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="dll-pill <?= $pillCls ?>"><?= e(__('submit.status_' . $st)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<script>
(() => {
    const roleInput = document.getElementById('app-role');
    const badge = document.getElementById('dll-apply-active-badge');
    const cards = document.querySelectorAll('[data-apply-role]');
    const panels = document.querySelectorAll('[data-role-questions]');
    if (!roleInput || !cards.length) return;

    const titles = {
        list_helper: <?= json_encode(__('apply.role_helper'), JSON_UNESCAPED_UNICODE) ?>,
        list_editor: <?= json_encode(__('apply.role_editor'), JSON_UNESCAPED_UNICODE) ?>,
        exposer: <?= json_encode(__('apply.role_exposer'), JSON_UNESCAPED_UNICODE) ?>,
    };

    function sync(role) {
        roleInput.value = role;
        if (badge && titles[role]) badge.textContent = titles[role];
        cards.forEach((c) => {
            const active = c.getAttribute('data-apply-role') === role;
            c.style.borderColor = active ? 'var(--accent)' : 'var(--card-border)';
            c.style.background = active ? 'var(--accent-soft)' : 'var(--card-bg)';
            c.setAttribute('aria-pressed', active ? 'true' : 'false');
            const chk = c.querySelector('[data-role-check]');
            if (chk) chk.style.display = active ? 'inline-flex' : 'none';
        });
        panels.forEach((p) => {
            const active = p.getAttribute('data-role-questions') === role;
            p.style.display = active ? 'grid' : 'none';
            p.querySelectorAll('textarea, input, select').forEach((el) => {
                el.disabled = !active;
            });
        });
    }

    cards.forEach((c) => c.addEventListener('click', () => sync(c.getAttribute('data-apply-role'))));
    sync(roleInput.value || 'list_helper');
})();
</script>
