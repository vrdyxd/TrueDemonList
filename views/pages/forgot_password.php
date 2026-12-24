<?php declare(strict_types=1); ?>
<section class="dll-card" style="max-width: 480px; margin: 28px auto;">
    <h1 style="margin-top: 0;"><?= icon('lock', 22) ?> <?= e(__('auth.forgot_title')) ?></h1>
    <p class="dll-muted"><?= e(__('auth.forgot_desc')) ?></p>
    <?php if (!empty($error)): ?><div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div><?php endif; ?>
    <?php if (!empty($success)): ?><div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('forgot-password')) ?>" class="dll-form-stack">
        <?= csrf_field() ?>
        <div class="dll-field">
            <label for="fp-ident"><?= e(__('auth.username_or_email')) ?></label>
            <input id="fp-ident" type="text" name="identifier" class="dll-input" required>
        </div>
        <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('auth.forgot_btn')) ?></button>
    </form>
</section>
