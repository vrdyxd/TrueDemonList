<?php
declare(strict_types=1);
?>
<section class="dll-card" style="max-width: 440px; margin: 28px auto;">
    <h1 style="margin: 0 0 18px;"><?= e(__('auth.login_title')) ?></h1>

    <?php if (!empty($error)): ?>
        <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
        <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e((string) ($next ?? url(''))) ?>">

        <div class="dll-field">
            <label for="login-ident"><?= e(__('auth.username_or_email')) ?></label>
            <input id="login-ident" type="text" name="identifier" class="dll-input" required autofocus value="<?= e((string) ($identifier ?? '')) ?>">
        </div>

        <div class="dll-field">
            <label for="login-pass"><?= e(__('auth.password')) ?></label>
            <input id="login-pass" type="password" name="password" class="dll-input" required>
        </div>

        <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('auth.login_btn')) ?></button>
    </form>

    <?php if (trim((string) config('discord.client_id', '')) !== ''): ?>
        <div style="margin-top: 12px;">
            <a class="dll-btn" href="<?= e(url('auth/discord')) ?>" style="width: 100%; justify-content: center;">
                <?= icon('bot', 16) ?> <?= e(__('auth.login_discord')) ?>
            </a>
        </div>
    <?php endif; ?>

    <?php if (is_local_host()): ?>
        <div style="margin-top: 12px;">
            <a class="dll-btn" href="<?= e(url('auth/local-profile')) ?>" style="width: 100%; justify-content: center;">
                <?= icon('shield', 16) ?> <?= e(__('auth.local_profile_btn')) ?>
            </a>
        </div>
    <?php endif; ?>

    <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 18px 0;">
    <form method="post" action="<?= e(url('auth/bot-code')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>
        <strong style="font-size: 0.9rem;"><?= icon('bot', 15) ?> <?= e(__('auth.bot_code_title')) ?></strong>
        <small class="dll-muted" style="line-height: 1.4;"><?= e(__('auth.bot_code_desc')) ?></small>
        <div style="display: flex; gap: 8px;">
            <input type="text" name="bot_code" class="dll-input" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="<?= e(__('auth.bot_code_placeholder')) ?>" required>
            <button type="submit" class="dll-btn dll-btn-sm" style="white-space: nowrap;"><?= e(__('auth.bot_code_btn')) ?></button>
        </div>
    </form>

    <p class="dll-muted" style="margin: 14px 0 0; text-align: center; font-size: 0.86rem;">
        <a href="<?= e(url('forgot-password')) ?>"><?= e(__('auth.forgot_link')) ?></a>
    </p>
    <p class="dll-muted" style="margin: 8px 0 0; text-align: center; font-size: 0.88rem;">
        <?= e(__('auth.no_account')) ?> <a href="<?= e(url('register')) ?>"><?= e(__('auth.register_btn')) ?></a>
    </p>
</section>
