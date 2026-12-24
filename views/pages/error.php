<?php
declare(strict_types=1);
?>
<section class="dll-card" style="max-width: 660px; margin: 36px auto; text-align: center; overflow-wrap: anywhere; word-break: break-word;">
    <span class="dll-badge">HTTP <?= (int) ($statusCode ?? 404) ?></span>
    <h1 style="margin: 14px 0 8px; font-size: clamp(1.15rem, 2.5vw, 1.55rem); line-height: 1.35; overflow-wrap: anywhere;"><?= e((string) ($errorMessage ?? __('errors.not_found_title'))) ?></h1>
    <p class="dll-muted" style="margin: 0 0 22px;">
        <code><?= e((string) ($requestPath ?? '/')) ?></code>
    </p>
    <a class="dll-btn dll-btn-primary" href="<?= e(nav_url('list')) ?>"><?= e(__('common.back_home')) ?></a>
</section>
