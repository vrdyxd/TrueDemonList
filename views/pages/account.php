<?php
declare(strict_types=1);
?>
<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
    <div style="display: flex; align-items: center; gap: 16px;">
        <img class="dll-avatar-lg" style="width: 72px; height: 72px;" src="<?= e((string) $user['resolved_avatar']) ?>" alt="">
        <div>
            <h1 style="margin: 0; font-size: 1.65rem;"><?= e(__('account.title')) ?></h1>
            <small class="dll-muted">@<?= e((string) $user['username']) ?> · <?= e(number_format((float) ($user['points'] ?? 0), 2)) ?> pts</small>
        </div>
    </div>
    <a class="dll-btn dll-btn-primary" href="<?= e(url('players/' . (int) $user['id'])) ?>">
        <?= e(__('account.view_public_profile')) ?> →
    </a>
</section>

<?php if (!empty($error)): ?>
    <div class="dll-alert dll-alert-error"><?= e((string) $error) ?></div>
<?php endif; ?>
<?php if (!empty($success)): ?>
    <div class="dll-alert dll-alert-success"><?= e((string) $success) ?></div>
<?php endif; ?>

<div class="dll-grid dll-grid-2">
    <section class="dll-card">
        <h2 style="margin-top: 0;"><?= e(__('account.profile_section')) ?></h2>
        <form method="post" action="<?= e(url('account')) ?>" class="dll-form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">

            <div class="dll-field">
                <label for="acc-dn"><?= e(__('auth.display_name')) ?></label>
                <input id="acc-dn" type="text" name="display_name" class="dll-input" maxlength="60" value="<?= e((string) ($user['display_name'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-cc"><?= e(__('auth.country')) ?></label>
                <select id="acc-cc" name="country_code" class="dll-select">
                    <option value="">—</option>
                    <?php foreach (($countries ?? []) as $code => $name): ?>
                        <option value="<?= e($code) ?>" <?= strtoupper((string) ($user['country_code'] ?? '')) === $code ? 'selected' : '' ?>>
                            <?= e($name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dll-field">
                <label for="acc-avatar"><?= e(__('account.avatar_url')) ?></label>
                <input id="acc-avatar" type="url" name="avatar_url" class="dll-input" maxlength="512" placeholder="https://..." value="<?= e((string) ($user['avatar_url'] ?? '')) ?>">
                <small class="dll-muted"><?= e(__('account.avatar_hint')) ?></small>
            </div>

            <div class="dll-field">
                <label for="acc-bio"><?= e(__('account.bio')) ?></label>
                <textarea id="acc-bio" name="bio" rows="3" maxlength="600" class="dll-input"><?= e((string) ($user['bio'] ?? '')) ?></textarea>
            </div>

            <div class="dll-field">
                <label for="acc-gd"><?= e(__('account.gd_username')) ?></label>
                <input id="acc-gd" type="text" name="gd_username" class="dll-input" maxlength="60" value="<?= e((string) ($user['gd_username'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-yt"><?= e(__('account.youtube')) ?></label>
                <input id="acc-yt" type="url" name="youtube_channel" class="dll-input" placeholder="https://youtube.com/@..." value="<?= e((string) ($user['youtube_channel'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-tw"><?= e(__('account.twitch')) ?></label>
                <input id="acc-tw" type="url" name="twitch_url" class="dll-input" placeholder="https://twitch.tv/..." value="<?= e((string) ($user['twitch_url'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-x"><?= e(__('account.twitter')) ?></label>
                <input id="acc-x" type="url" name="twitter_url" class="dll-input" placeholder="https://x.com/..." value="<?= e((string) ($user['twitter_url'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-tgk"><?= e(__('account.telegram_channel')) ?></label>
                <input id="acc-tgk" type="text" name="telegram_channel" class="dll-input" placeholder="https://t.me/your_channel или @channel" value="<?= e((string) ($user['telegram_channel'] ?? '')) ?>">
            </div>

            <?php
            $curCc = strtoupper((string) ($user['country_code'] ?? ''));
            $curSub = strtoupper((string) ($user['subdivision_code'] ?? ''));
            $curSubsMap = ($curCc !== '' && isset($subdivisions[$curCc])) ? (array) $subdivisions[$curCc] : [];
            ?>
            <div class="dll-field">
                <label for="acc-subdiv"><?= e(__('account.subdivision')) ?></label>
                <select id="acc-subdiv" name="subdivision_code" class="dll-select" data-selected="<?= e($curSub) ?>">
                    <option value="">—</option>
                    <?php foreach ($curSubsMap as $sCode => $sName): ?>
                        <option value="<?= e((string) $sCode) ?>" <?= $curSub === strtoupper((string) $sCode) ? 'selected' : '' ?>>
                            <?= e((string) $sName) ?> (<?= e((string) $sCode) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dll-field">
                <label for="acc-pinned"><?= e(__('account.pinned_levels')) ?></label>
                <input id="acc-pinned" type="text" name="pinned_demon_ids" class="dll-input" placeholder="IDs comma-separated, e.g. 1,2,3" value="<?= e((string) ($user['pinned_demon_ids'] ?? '')) ?>">
            </div>

            <div class="dll-field">
                <label for="acc-fvid"><?= e(__('account.featured_video')) ?></label>
                <input id="acc-fvid" type="url" name="featured_video_url" class="dll-input" placeholder="https://youtube.com/watch?v=..." value="<?= e((string) ($user['featured_video_url'] ?? '')) ?>">
            </div>

            <div id="staff-contacts" class="dll-card" style="padding: 14px; background: var(--input-bg); border-color: var(--accent);">
                <strong style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px; font-size: 0.92rem;">
                    <?= icon('users', 15) ?> <?= e(__('account.public_contacts_title')) ?>
                </strong>
                <p class="dll-muted" style="margin: 0 0 12px; font-size: 0.8rem;"><?= e(__('account.public_contacts_desc')) ?></p>
                <input type="hidden" name="staff_contacts_submitted" value="1">
                <div class="dll-form-stack">
                    <div class="dll-field">
                        <label for="acc-c-tg"><?= e(__('account.contact_telegram')) ?></label>
                        <input id="acc-c-tg" type="text" name="contact_telegram" class="dll-input" placeholder="@username / https://t.me/username" value="<?= e((string) ($user['contact_telegram'] ?? '')) ?>">
                    </div>
                    <div class="dll-field">
                        <label for="acc-c-dc"><?= e(__('account.contact_discord')) ?></label>
                        <input id="acc-c-dc" type="text" name="contact_discord" class="dll-input" placeholder="username (e.g. your_username)" value="<?= e((string) ($user['contact_discord'] ?? $user['discord_username'] ?? '')) ?>">
                    </div>
                    <div class="dll-field">
                        <label for="acc-c-vk"><?= e(__('account.contact_vk')) ?></label>
                        <input id="acc-c-vk" type="text" name="contact_vk" class="dll-input" placeholder="https://vk.com/..." value="<?= e((string) ($user['contact_vk'] ?? '')) ?>">
                    </div>
                    <?php if (\App\Services\AuthService::isStaff($user)): ?>
                        <label class="dll-checkbox-pill" style="font-size: 0.84rem;">
                            <input type="checkbox" name="show_in_contacts" value="1" <?= !isset($user['show_in_contacts']) || !empty($user['show_in_contacts']) ? 'checked' : '' ?>>
                            <span><?= e(__('account.show_in_contacts')) ?></span>
                        </label>
                    <?php endif; ?>
                </div>
            </div>

            <input type="hidden" name="prefs_submitted" value="1">
            <?php
            $np = [];
            if (!empty($user['notification_prefs'])) {
                $decNp = json_decode((string) $user['notification_prefs'], true);
                if (is_array($decNp)) $np = $decNp;
            }
            ?>
            <div class="dll-card" style="padding: 12px; background: var(--input-bg);">
                <strong style="display: block; margin-bottom: 8px; font-size: 0.86rem;"><?= icon('bell', 14) ?> <?= e(__('account.notif_prefs_title')) ?></strong>
                <div style="display: grid; gap: 6px; font-size: 0.82rem;">
                    <?php foreach (['records', 'clans', 'achievements', 'system'] as $cat): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                            <span><?= e(ucfirst($cat)) ?></span>
                            <div style="display: flex; gap: 10px;">
                                <label><input type="checkbox" name="pref_in_app_<?= $cat ?>" value="1" <?= ($np['in_app'][$cat] ?? true) ? 'checked' : '' ?>> Web</label>
                                <label><input type="checkbox" name="pref_discord_<?= $cat ?>" value="1" <?= ($np['discord'][$cat] ?? true) ? 'checked' : '' ?>> Discord</label>
                                <label><input type="checkbox" name="pref_telegram_<?= $cat ?>" value="1" <?= ($np['telegram'][$cat] ?? true) ? 'checked' : '' ?>> Telegram</label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <label class="dll-checkbox-pill">
                <input type="checkbox" name="discord_dm_enabled" value="1" <?= !empty($user['discord_dm_enabled']) ? 'checked' : '' ?>>
                <span><?= e(__('account.discord_dm')) ?></span>
            </label>

            <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('account.save_profile')) ?></button>
        </form>
    </section>

    <section class="dll-card" style="align-self: start;">
        <h2 style="margin-top: 0;"><?= e(__('account.password_section')) ?></h2>
        <form method="post" action="<?= e(url('account')) ?>" class="dll-form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">

            <div class="dll-field">
                <label for="pw-cur"><?= e(__('account.current_password')) ?></label>
                <input id="pw-cur" type="password" name="current_password" class="dll-input" required>
            </div>

            <div class="dll-field">
                <label for="pw-new"><?= e(__('account.new_password')) ?></label>
                <input id="pw-new" type="password" name="new_password" class="dll-input" required minlength="8">
            </div>

            <div class="dll-field">
                <label for="pw-conf"><?= e(__('account.new_password_confirm')) ?></label>
                <input id="pw-conf" type="password" name="new_password_confirm" class="dll-input" required minlength="8">
            </div>

            <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('account.update_password')) ?></button>
        </form>

        <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 24px 0;">

        <h2 style="margin-top: 0;"><?= icon('message', 18) ?> <?= e(__('social.discord_section')) ?></h2>
        <?php if (!empty($discordOauthEnabled) && empty($user['discord_user_id'])): ?>
            <div style="margin-bottom: 12px;">
                <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('auth/discord')) ?>"><?= icon('bot', 15) ?> <?= e(__('auth.login_discord')) ?></a>
            </div>
        <?php endif; ?>
        <?php if (!empty($user['discord_user_id'])): ?>
            <p class="dll-muted" style="margin: 0 0 12px;">
                <?= e(__('social.discord_linked_as', ['id' => (string) $user['discord_user_id']])) ?>
                <?php if (!empty($user['discord_username'])): ?>
                    (<strong><?= e((string) $user['discord_username']) ?></strong>)
                <?php endif; ?>
            </p>
            <form method="post" action="<?= e(url('account')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="discord_unlink">
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('social.discord_unlink_btn')) ?></button>
            </form>
        <?php else: ?>
            <?php if (!empty($discordBotToken)): ?>
                <p class="dll-notice" style="margin: 0 0 10px;">
                    <?= e(__('social.discord_bot_send_cmd')) ?>: <code>/link <?= e((string) $discordBotToken) ?></code>
                </p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('account')) ?>" style="margin-bottom: 14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="discord_bot_token">
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= icon('bot', 14) ?> <?= e(__('social.discord_bot_token_btn')) ?></button>
            </form>

            <form method="post" action="<?= e(url('account')) ?>" class="dll-form-stack" style="margin-bottom: 14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="discord_request">
                <div class="dll-field">
                    <label for="dc-id"><?= e(__('social.discord_id_label')) ?></label>
                    <input id="dc-id" type="text" name="discord_user_id" class="dll-input" placeholder="123456789012345678" required>
                </div>
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('social.discord_send_code')) ?></button>
            </form>

            <form method="post" action="<?= e(url('account')) ?>" class="dll-form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="discord_confirm">
                <div class="dll-field">
                    <label for="dc-code"><?= e(__('social.discord_code_label')) ?></label>
                    <input id="dc-code" type="text" name="discord_code" class="dll-input" maxlength="6" placeholder="000000" required>
                </div>
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('social.discord_confirm_btn')) ?></button>
            </form>
        <?php endif; ?>

        <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 24px 0;">

        <h2 style="margin-top: 0;"><?= icon('send', 18) ?> <?= e(__('social.telegram_section')) ?></h2>
        <?php if (!empty($user['telegram_chat_id'])): ?>
            <p class="dll-muted" style="margin: 0 0 10px;">
                Telegram Chat ID: <strong><?= e((string) $user['telegram_chat_id']) ?></strong>
                <?= !empty($user['telegram_username']) ? '(@' . e((string) $user['telegram_username']) . ')' : '' ?>
            </p>
            <form method="post" action="<?= e(url('account')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tg_unlink">
                <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('social.tg_unlink_btn')) ?></button>
            </form>
        <?php else: ?>
            <?php if (!empty($user['telegram_link_token'])): ?>
                <p class="dll-notice" style="margin: 0 0 10px;">
                    <?= e(__('social.tg_send_cmd')) ?>: <code>/start <?= e((string) $user['telegram_link_token']) ?></code>
                </p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('account')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="tg_generate">
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('social.tg_generate_btn')) ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>

<script>
(() => {
    const ccSel = document.getElementById('acc-cc');
    const subSel = document.getElementById('acc-subdiv');
    if (!ccSel || !subSel) return;
    const CFG = window.DLL_CONFIG || {};

    async function loadRegions(cc, keepSelected) {
        subSel.innerHTML = '<option value="">—</option>';
        if (!cc) return;
        try {
            const resp = await fetch(`${CFG.basePath || ''}/api/subdivisions?country=${encodeURIComponent(cc)}`);
            const data = await resp.json();
            if (!data || !data.items) return;
            for (const [code, name] of Object.entries(data.items)) {
                const opt = document.createElement('option');
                opt.value = code;
                opt.textContent = `${name} (${code})`;
                if (keepSelected && code.toUpperCase() === keepSelected.toUpperCase()) {
                    opt.selected = true;
                }
                subSel.appendChild(opt);
            }
        } catch {}
    }

    ccSel.addEventListener('change', () => {
        loadRegions(ccSel.value, '');
    });
})();
</script>
