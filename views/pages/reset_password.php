<?php declare(strict_types=1); ?>
<section class="dll-card" style="max-width: 480px; margin: 28px auto;">
    <h1 style="margin-top: 0;"><?= icon('lock', 22) ?> <?= e(__('auth.reset_title')) ?></h1>
    <?php if (!empty($error)): ?><div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('reset-password')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e((string) ($token ?? '')) ?>">
        <div class="dll-field">
            <label for="rp-pw"><?= e(__('account.new_password')) ?></label>
            <input id="rp-pw" type="password" name="password" class="dll-input" required minlength="8">
        </div>
        <div class="dll-field">
            <label for="rp-pw2"><?= e(__('auth.password_confirm')) ?></label>
            <input id="rp-pw2" type="password" name="password_confirm" class="dll-input" required minlength="8">
        </div>
        <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('account.update_password')) ?></button>
    </form>
</section>
