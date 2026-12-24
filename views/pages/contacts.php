<?php
declare(strict_types=1);

use App\Services\AuthService;

$contacts = (array) ($contacts ?? []);
$authUser = AuthService::currentUser();
$isStaff = AuthService::isStaff($authUser);
?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1 style="margin: 0 0 6px;"><?= icon('users', 24) ?> <?= e(__('contacts.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('contacts.subtitle')) ?></p>
    </div>
    <?php if ($isStaff): ?>
        <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('account#staff-contacts')) ?>">
            <?= icon('settings', 14) ?> <span><?= e(__('contacts.edit_mine')) ?></span>
        </a>
    <?php endif; ?>
</section>

<?php if ($contacts === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('contacts.empty')) ?></p>
    </section>
<?php else: ?>
    <section class="dll-card" style="padding: 10px 14px;">
        <div class="dll-contacts-list">
            <?php foreach ($contacts as $idx => $m): ?>
                <?php
                $num = $idx + 1;
                $roleKey = (string) ($m['role'] ?? 'helper');
                $roleClass = match ($roleKey) {
                    'owner' => 'is-owner',
                    'admin' => 'is-admin',
                    'moderator', 'list_editor' => 'is-editor',
                    default => 'is-helper',
                };
                ?>
                <div class="dll-contact-row">
                    <div class="dll-contact-left">
                        <span class="dll-contact-num"><?= $num ?>.</span>
                        <img class="dll-avatar-sm" src="<?= e((string) ($m['avatar_url'] ?? '')) ?>" alt="" loading="lazy" style="width: 34px; height: 34px;">
                        <div class="dll-contact-identity">
                            <div class="dll-contact-name-line">
                                <?php if (!empty($m['country_code'])): ?>
                                    <?= flag_img((string) $m['country_code'], (string) ($m['country_name'] ?? '')) ?>
                                <?php endif; ?>
                                <?php if (!empty($m['profile_url'])): ?>
                                    <a href="<?= e((string) $m['profile_url']) ?>" class="dll-contact-name"><?= e((string) $m['display_name']) ?></a>
                                <?php else: ?>
                                    <strong class="dll-contact-name"><?= e((string) $m['display_name']) ?></strong>
                                <?php endif; ?>
                                <span class="dll-contact-role <?= $roleClass ?>"><?= e((string) $m['role_label']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="dll-contact-actions">
                        <?php if (!empty($m['telegram_url'])): ?>
                            <a class="dll-btn dll-btn-sm dll-contact-btn" href="<?= e((string) $m['telegram_url']) ?>" target="_blank" rel="noopener noreferrer" title="Telegram">
                                <?= icon('telegram', 14) ?> <span>Telegram</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($m['vk_url'])): ?>
                            <a class="dll-btn dll-btn-sm dll-contact-btn" href="<?= e((string) $m['vk_url']) ?>" target="_blank" rel="noopener noreferrer" title="VK">
                                <?= icon('vk', 14) ?> <span>VK</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!empty($m['discord_handle'])): ?>
                            <button
                                type="button"
                                class="dll-btn dll-btn-sm dll-contact-btn"
                                data-open-discord-modal="<?= e((string) $m['discord_handle']) ?>"
                                data-discord-owner="<?= e((string) $m['display_name']) ?>"
                                title="Discord"
                            >
                                <?= icon('discord', 15) ?> <span>Discord</span>
                            </button>
                        <?php endif; ?>
                        <?php if (empty($m['telegram_url']) && empty($m['vk_url']) && empty($m['discord_handle'])): ?>
                            <span class="dll-muted" style="font-size: 0.82rem;"><?= e(__('contacts.no_direct_links')) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Discord Username Modal Window -->
<div class="dll-modal-backdrop" id="dll-discord-modal-bg"></div>
<div class="dll-modal" id="dll-discord-modal" role="dialog" aria-modal="true" aria-labelledby="dll-dc-modal-title">
    <div class="dll-modal-head">
        <h3 id="dll-dc-modal-title" style="margin: 0; display: flex; align-items: center; gap: 8px;">
            <?= icon('discord', 18) ?> <span>Discord</span>
        </h3>
        <button type="button" class="dll-btn dll-btn-sm" data-close-discord-modal aria-label="<?= e(__('common.close')) ?>"><?= icon('x', 14) ?></button>
    </div>
    <p class="dll-muted" id="dll-dc-modal-owner" style="margin: 0 0 10px; font-size: 0.88rem;"></p>
    <div style="display: flex; align-items: center; gap: 8px; padding: 12px 14px; border-radius: var(--radius-sm); background: var(--input-bg); border: 1px solid var(--card-border);">
        <code id="dll-dc-modal-handle" style="font-size: 1.05rem; font-weight: 800; color: var(--text); flex: 1; user-select: all;"></code>
        <button type="button" class="dll-btn dll-btn-primary dll-btn-sm" id="dll-dc-modal-copy">
            <?= icon('copy', 14) ?> <span><?= e(__('common.copy')) ?></span>
        </button>
    </div>
</div>

<script>
(() => {
    const bg = document.getElementById('dll-discord-modal-bg');
    const modal = document.getElementById('dll-discord-modal');
    const ownerEl = document.getElementById('dll-dc-modal-owner');
    const handleEl = document.getElementById('dll-dc-modal-handle');
    const copyBtn = document.getElementById('dll-dc-modal-copy');
    if (!bg || !modal) return;
    let currentHandle = '';
    const close = () => { bg.classList.remove('is-open'); modal.classList.remove('is-open'); };
    document.querySelectorAll('[data-open-discord-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            currentHandle = btn.getAttribute('data-open-discord-modal') || '';
            const owner = btn.getAttribute('data-discord-owner') || '';
            if (ownerEl) ownerEl.textContent = owner;
            if (handleEl) handleEl.textContent = currentHandle;
            bg.classList.add('is-open');
            modal.classList.add('is-open');
        });
    });
    document.querySelectorAll('[data-close-discord-modal]').forEach((b) => b.addEventListener('click', close));
    bg.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            if (!currentHandle) return;
            try { await navigator.clipboard.writeText(currentHandle); } catch {}
            if (window.DLLToast) window.DLLToast('Discord: ' + currentHandle, 'success');
        });
    }
})();
</script>
