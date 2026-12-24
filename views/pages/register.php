<?php
declare(strict_types=1);
$old = (array) ($old ?? []);
?>
<section class="dll-card" style="max-width: 480px; margin: 24px auto;">
    <h1 style="margin: 0 0 18px;"><?= e(__('auth.register_title')) ?></h1>

    <?php if (!empty($error)): ?>
        <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('register')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>

        <div class="dll-field">
            <label for="reg-user"><?= e(__('auth.username')) ?></label>
            <input id="reg-user" type="text" name="username" class="dll-input" required minlength="3" maxlength="32" value="<?= e((string) ($old['username'] ?? '')) ?>">
        </div>

        <div class="dll-field">
            <label for="reg-dn"><?= e(__('auth.display_name')) ?></label>
            <input id="reg-dn" type="text" name="display_name" class="dll-input" maxlength="60" value="<?= e((string) ($old['display_name'] ?? '')) ?>">
        </div>

        <div class="dll-field">
            <label for="reg-email"><?= e(__('auth.email')) ?></label>
            <input id="reg-email" type="email" name="email" class="dll-input" maxlength="120" value="<?= e((string) ($old['email'] ?? '')) ?>">
        </div>

        <div class="dll-field">
            <label for="reg-cc"><?= e(__('auth.country')) ?></label>
            <select id="reg-cc" name="country_code" class="dll-select">
                <option value="">—</option>
                <?php foreach (($countries ?? []) as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= ($old['country_code'] ?? '') === $code ? 'selected' : '' ?>>
                        <?= e($code . ' — ' . $name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="dll-field">
            <label for="reg-pass"><?= e(__('auth.password')) ?></label>
            <input id="reg-pass" type="password" name="password" class="dll-input" required minlength="8">
        </div>

        <div class="dll-field">
            <label for="reg-pass2"><?= e(__('auth.password_confirm')) ?></label>
            <input id="reg-pass2" type="password" name="password_confirm" class="dll-input" required minlength="8">
        </div>

        <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('auth.register_btn')) ?></button>
    </form>

    <p class="dll-muted" style="margin: 16px 0 0; text-align: center; font-size: 0.88rem;">
        <?= e(__('auth.have_account')) ?> <a href="<?= e(url('login')) ?>"><?= e(__('auth.login_btn')) ?></a>
    </p>
</section>
