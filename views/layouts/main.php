<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\I18n;
use App\Core\ThemeManager;
use App\Services\AuthService;
use App\Services\NotificationService;

$listName = (string) Config::get('list.name', 'True DemonList');
$shortName = (string) Config::get('list.short_name', 'DLL');
$tagline = (string) Config::get('list.tagline', '');
$brandMode = (string) Config::get('list.branding.mode', 'logo');
$logoDark = (string) Config::get('list.branding.logo_dark', 'config/assets/true-demonlist-dark.png');
$logoLight = (string) Config::get('list.branding.logo_light', 'config/assets/true-demonlist-light.png');
$favicon = (string) Config::get('list.branding.favicon', 'config/assets/logo.png');
$logoHeight = (int) Config::get('list.branding.logo_height', 38);
$logoMaxW = (int) Config::get('list.branding.logo_max_width', 220);

$locale = current_locale();
$theme = active_theme();
$bg = active_background();
$font = ThemeManager::activeFont();
$googleFontHref = ThemeManager::googleFontHref($font);
$inlineVars = ThemeManager::inlineCssVariables();
$sharedTheme = ThemeManager::sharedTheme();

$embedParam = (string) Config::get('list.embed.query_param', 'embed');
$isEmbedded = (bool) Config::get('list.embed.allow_iframe', false)
    && isset($_GET[$embedParam])
    && $_GET[$embedParam] === '1';

$authUser = AuthService::currentUser();
$isLoggedIn = $authUser !== null;
$isStaff = AuthService::isStaff($authUser);
$unreadNotifCount = $isLoggedIn ? NotificationService::unreadCount((int) $authUser['id']) : 0;

$socialsCfg = (array) Config::get('list.socials', []);
$socials = [];
$socialLabels = [
    'discord' => 'Discord',
    'youtube' => 'YouTube',
    'telegram' => 'Telegram',
    'twitter' => 'Twitter / X',
    'github' => 'GitHub',
];
foreach ($socialLabels as $k => $label) {
    $href = trim((string) ($socialsCfg[$k] ?? ''));
    if ($href !== '') {
        $socials[] = ['key' => $k, 'label' => $label, 'url' => $href];
    }
}

$contactCfg = (array) Config::get('list.contact', []);
$creatorName = trim((string) ($contactCfg['creator_name'] ?? 'List Owner')) ?: 'List Owner';
$creatorRole = trim((string) ($contactCfg['creator_role'] ?? 'List Creator & Owner'));
$creatorBio = trim((string) ($contactCfg['creator_bio'] ?? ''));
$creatorTgUrl = trim((string) ($contactCfg['telegram_url'] ?? ($socialsCfg['telegram'] ?? 'https://t.me/')));
$creatorTgHandle = trim((string) ($contactCfg['telegram_handle'] ?? '@your_handle'));
$creatorDsUrl = trim((string) ($contactCfg['discord_url'] ?? ($socialsCfg['discord'] ?? 'https://discord.com/')));
$creatorDsHandle = trim((string) ($contactCfg['discord_handle'] ?? ''));
$creatorInitial = mb_strtoupper(mb_substr($creatorName, 0, 1, 'UTF-8'), 'UTF-8');

$fullTitle = !empty($pageTitle) ? $pageTitle . ' — ' . $listName : $listName;
$ogTitle = (string) ($ogTitle ?? $fullTitle);
$ogDescription = (string) ($ogDescription ?? $tagline);
$ogImage = (string) ($ogImage ?? Config::publicUrl($favicon));
$ogUrl = (string) ($ogUrl ?? Config::publicUrl(ltrim((string) ($currentPath ?? ''), '/')));

$clientConfigJson = json_encode(
    ThemeManager::clientConfig(),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
$clientI18nJson = json_encode(
    I18n::clientDictionary(),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>" data-theme="<?= e($theme) ?>" data-bg="<?= e($bg) ?>" data-font="<?= e($font) ?>"<?= $isEmbedded ? ' data-embed="1"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="<?= e((string) Config::get('list.colors.accent', '#6366f1')) ?>">
    <meta name="description" content="<?= e($ogDescription) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($listName) ?>">
    <meta property="og:title" content="<?= e($ogTitle) ?>">
    <meta property="og:description" content="<?= e($ogDescription) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:url" content="<?= e($ogUrl) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($ogTitle) ?>">
    <meta name="twitter:description" content="<?= e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">
    <title><?= e($fullTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset($favicon)) ?>">
    <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
    <?php if ($googleFontHref !== null): ?>
        <link id="dll-google-font" rel="stylesheet" href="<?= e($googleFontHref) ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= e(asset('assets/css/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/backgrounds.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/navbar.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/list.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/level.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/profile-stats.css')) ?>">

    <?php if ($inlineVars !== ''): ?>
        <style id="dll-brand-vars"><?= $inlineVars ?></style>
    <?php endif; ?>

    <script>
        window.DLL_CONFIG = <?= $clientConfigJson ?: '{}' ?>;
        window.DLL_I18N = <?= $clientI18nJson ?: '{}' ?>;
        window.__ = function (key, params) {
            var dict = window.DLL_I18N || {};
            var text = Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
            if (params && typeof params === 'object') {
                for (var k in params) {
                    if (Object.prototype.hasOwnProperty.call(params, k)) {
                        text = String(text).split('{' + k + '}').join(String(params[k]));
                    }
                }
            }
            return text;
        };
    </script>
</head>
<body>

<div class="dll-bg-layer" aria-hidden="true">
    <div class="dll-bg-mesh"></div>
    <div class="dll-bg-grid"></div>
    <canvas id="dll-bg-canvas" class="dll-bg-canvas"></canvas>
    <div class="dll-bg-video-wrap">
        <video id="dll-bg-video" class="dll-bg-video" autoplay muted loop playsinline></video>
        <img id="dll-bg-image" class="dll-bg-image" alt="">
        <div class="dll-bg-video-veil"></div>
    </div>
</div>

<header class="dll-header">
    <div class="dll-header-inner">
        <a class="dll-brand" href="<?= e(nav_url('')) ?>" aria-label="<?= e($listName) ?>">
            <?php if ($brandMode === 'logo' || $brandMode === 'both'): ?>
                <?php if ($logoDark === $logoLight): ?>
                    <img class="dll-brand-logo" src="<?= e(asset($logoDark)) ?>" alt="<?= e($listName) ?>" style="height: <?= $logoHeight ?>px; max-width: <?= $logoMaxW ?>px;">
                <?php else: ?>
                    <img class="dll-brand-logo dll-logo-dark" src="<?= e(asset($logoDark)) ?>" alt="<?= e($listName) ?>" style="height: <?= $logoHeight ?>px; max-width: <?= $logoMaxW ?>px;">
                    <img class="dll-brand-logo dll-logo-light" src="<?= e(asset($logoLight)) ?>" alt="<?= e($listName) ?>" style="height: <?= $logoHeight ?>px; max-width: <?= $logoMaxW ?>px;">
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($brandMode === 'text' || $brandMode === 'both'): ?>
                <span class="dll-brand-text"><?= e($listName) ?></span>
            <?php endif; ?>
        </a>

        <nav class="dll-nav-mega" aria-label="Main navigation">
            <!-- EXPLORE -->
            <div class="dll-dropdown">
                <button type="button" class="dll-nav-trigger" data-dropdown-trigger aria-expanded="false">
                    <span><?= e(__('nav.explore')) ?></span>
                    <span class="dll-caret" aria-hidden="true"><?= icon('chevron-down', 14) ?></span>
                </button>
                <div class="dll-dropdown-menu" role="menu">
                    <a class="dll-dropdown-item" href="<?= e(nav_url('list')) ?>"><?= icon('list', 15) ?><span><?= e(__('nav.main_list')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('pending')) ?>"><?= icon('sparkles', 15) ?><span><?= e(__('nav.pending_list')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('upcoming')) ?>"><?= icon('flame', 15) ?><span><?= e(__('nav.upcoming')) ?></span></a>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('stats')) ?>"><?= icon('chart', 15) ?><span><?= e(__('nav.stats_viewer')) ?></span></a>
                    <?php if (Config::featureEnabled('packs_enabled')): ?>
                        <a class="dll-dropdown-item" href="<?= e(nav_url('packs')) ?>"><?= icon('package', 15) ?><span><?= e(__('nav.packs')) ?></span></a>
                    <?php endif; ?>
                    <?php if (Config::featureEnabled('achievements_enabled')): ?>
                        <a class="dll-dropdown-item" href="<?= e(nav_url('achievements')) ?>"><?= icon('trophy', 15) ?><span><?= e(__('profile.tab_achievements')) ?></span></a>
                    <?php endif; ?>
                    <?php if (Config::featureEnabled('clans_enabled')): ?>
                        <a class="dll-dropdown-item" href="<?= e(nav_url('clans')) ?>"><?= icon('shield', 15) ?><span><?= e(__('nav.clans')) ?></span></a>
                    <?php endif; ?>
                    <?php if (Config::featureEnabled('custom_lists_enabled')): ?>
                        <a class="dll-dropdown-item" href="<?= e(nav_url('lists')) ?>"><?= icon('grid', 15) ?><span><?= e(__('nav.custom_lists')) ?></span></a>
                    <?php endif; ?>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('changelog')) ?>"><?= icon('history', 15) ?><span><?= e(__('nav.changelog')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('themes')) ?>"><?= icon('palette', 15) ?><span><?= e(__('nav.themes_gallery')) ?></span></a>
                </div>
            </div>

            <!-- INTERACTIVE HUB -->
            <div class="dll-dropdown">
                <button type="button" class="dll-nav-trigger" data-dropdown-trigger aria-expanded="false">
                    <span><?= e(__('nav.interactive')) ?></span>
                    <span class="dll-caret" aria-hidden="true"><?= icon('chevron-down', 14) ?></span>
                </button>
                <div class="dll-dropdown-menu" role="menu">
                    <a class="dll-dropdown-item" href="<?= e(nav_url('higher-lower')) ?>"><?= icon('arrow-up', 15) ?><span><?= e(__('nav.higher_lower')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('roulette')) ?>"><?= icon('dice', 15) ?><span><?= e(__('nav.roulette')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('wrapped')) ?>"><?= icon('sparkles', 15) ?><span><?= e(__('nav.wrapped')) ?></span></a>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('todo')) ?>"><?= icon('bookmark', 15) ?><span><?= e(__('nav.todo')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('compare')) ?>"><?= icon('compare', 15) ?><span><?= e(__('nav.compare')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('compare-levels')) ?>"><?= icon('layers', 15) ?><span><?= e(__('nav.compare_levels')) ?></span></a>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('time-machine')) ?>"><?= icon('clock', 15) ?><span><?= e(__('nav.time_machine')) ?></span></a>
                </div>
            </div>

            <!-- SUBMIT -->
            <div class="dll-dropdown">
                <button type="button" class="dll-nav-trigger" data-dropdown-trigger aria-expanded="false">
                    <span><?= e(__('nav.submit')) ?></span>
                    <span class="dll-caret" aria-hidden="true"><?= icon('chevron-down', 14) ?></span>
                </button>
                <div class="dll-dropdown-menu" role="menu">
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=completion')) ?>"><?= icon('send', 15) ?><span><?= e(__('nav.submit_record')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=demon')) ?>"><?= icon('plus', 15) ?><span><?= e(__('nav.submit_level')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=upcoming')) ?>"><?= icon('flame', 15) ?><span><?= e(__('nav.submit_upcoming')) ?></span></a>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=pack')) ?>"><?= icon('package', 15) ?><span><?= e(__('nav.submit_pack')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=opinion')) ?>"><?= icon('message', 15) ?><span><?= e(__('nav.submit_opinion')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(url('submit?type=idea')) ?>"><?= icon('sparkles', 15) ?><span><?= e(__('nav.submit_idea')) ?></span></a>
                </div>
            </div>

            <!-- INFO -->
            <div class="dll-dropdown">
                <button type="button" class="dll-nav-trigger" data-dropdown-trigger aria-expanded="false">
                    <span><?= e(__('nav.info')) ?></span>
                    <span class="dll-caret" aria-hidden="true"><?= icon('chevron-down', 14) ?></span>
                </button>
                <div class="dll-dropdown-menu" role="menu">
                    <a class="dll-dropdown-item" href="<?= e(nav_url('guidelines')) ?>"><?= icon('book', 15) ?><span><?= e(__('nav.guidelines')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(url('api/docs')) ?>"><?= icon('bot', 15) ?><span><?= e(__('nav.api_docs')) ?></span></a>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(url('apply')) ?>"><?= icon('inbox', 15) ?><span><?= e(__('nav.apply_staff')) ?></span></a>
                    <a class="dll-dropdown-item" href="<?= e(nav_url('contacts')) ?>"><?= icon('users', 15) ?><span><?= e(__('nav.contacts')) ?></span></a>
                </div>
            </div>

            <!-- SOCIALS -->
            <div class="dll-dropdown">
                <button type="button" class="dll-nav-trigger" data-dropdown-trigger aria-expanded="false">
                    <span><?= e(__('nav.socials')) ?></span>
                    <span class="dll-caret" aria-hidden="true"><?= icon('chevron-down', 14) ?></span>
                </button>
                <div class="dll-dropdown-menu" role="menu">
                    <?php if ($socials !== []): ?>
                        <?php foreach ($socials as $soc): ?>
                            <a class="dll-dropdown-item" href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer">
                                <span><?= e($soc['label']) ?></span>
                                <?= icon('external', 14) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="dll-dropdown-item is-muted"><?= e(__('nav.no_socials')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </nav>

        <!-- Right Controls: Search (icon-only) | Theme (icon-only) | Language | Bell | Profile | Mobile Menu -->
        <div class="dll-header-actions">
            <button type="button" class="dll-icon-btn dll-icon-only" data-open-cmd-palette title="<?= e(__('nav.quick_search')) ?> (Ctrl+K)" aria-label="<?= e(__('nav.quick_search')) ?>">
                <?= icon('search', 17) ?>
            </button>

            <button type="button" class="dll-icon-btn dll-icon-only" data-open-theme-drawer title="<?= e(__('theme.title')) ?>" aria-label="<?= e(__('theme.title')) ?>">
                <?= icon('palette', 17) ?>
            </button>

            <div class="dll-dropdown">
                <button type="button" class="dll-icon-btn" data-dropdown-trigger aria-expanded="false" title="<?= e(__('lang.label')) ?>" aria-label="<?= e(__('lang.label')) ?>">
                    <?= icon('globe', 16) ?>
                    <span><?= e(strtoupper($locale)) ?></span>
                </button>
                <div class="dll-dropdown-menu is-right" style="min-width: 140px;">
                    <?php foreach (I18n::supportedLocales() as $code): ?>
                        <button type="button" class="dll-dropdown-item" data-locale-pick="<?= e($code) ?>">
                            <span><?= e(__('lang.' . $code)) ?></span>
                            <?php if ($code === $locale): ?><?= icon('check', 14) ?><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Notifications Bell -->
            <div class="dll-dropdown">
                <button type="button" id="dll-notif-trigger" class="dll-icon-btn dll-icon-only" data-dropdown-trigger aria-expanded="false" title="<?= e(__('nav.notifications')) ?>" aria-label="<?= e(__('nav.notifications')) ?>">
                    <?= icon('bell', 16) ?>
                    <span id="dll-notif-badge" class="dll-notif-badge" style="display: <?= $unreadNotifCount > 0 ? 'inline-flex' : 'none' ?>;">
                        <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?>
                    </span>
                </button>
                <div class="dll-dropdown-menu is-right dll-notif-panel">
                    <?php if ($isLoggedIn): ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 2px 6px 8px;">
                            <strong style="font-size: 0.84rem;"><?= e(__('nav.notifications')) ?></strong>
                            <button type="button" id="dll-notif-mark-all" class="dll-btn dll-btn-sm" style="padding: 3px 8px; font-size: 0.74rem;">
                                <?= e(__('notifications.mark_all_read')) ?>
                            </button>
                        </div>
                        <div id="dll-notif-dropdown-list" style="max-height: 290px; overflow-y: auto;">
                            <div class="dll-notif-empty"><?= e(__('nav.no_notifications')) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="dll-notif-empty"><?= e(__('notifications.login_prompt')) ?></div>
                    <?php endif; ?>
                    <div class="dll-dropdown-divider"></div>
                    <a class="dll-dropdown-item" href="<?= e(url('notifications')) ?>"><span><?= e(__('nav.view_all_notifications')) ?></span><?= icon('arrow-right', 14) ?></a>
                </div>
            </div>

            <!-- Profile -->
            <div class="dll-dropdown">
                <button type="button" class="dll-icon-btn" data-dropdown-trigger aria-expanded="false" title="<?= e(__('nav.profile')) ?>" aria-label="<?= e(__('nav.profile')) ?>">
                    <?php if ($isLoggedIn && !empty($authUser['resolved_avatar'])): ?>
                        <img src="<?= e((string) $authUser['resolved_avatar']) ?>" alt="" style="width:22px;height:22px;border-radius:6px;object-fit:cover;">
                        <span class="dll-btn-label"><?= e(AuthService::displayName($authUser)) ?></span>
                    <?php else: ?>
                        <?= icon('user', 16) ?>
                        <span class="dll-btn-label"><?= e(__('nav.login')) ?></span>
                    <?php endif; ?>
                </button>
                <div class="dll-dropdown-menu is-right">
                    <?php if ($isLoggedIn): ?>
                        <a class="dll-dropdown-item" href="<?= e(url('players/' . (int) $authUser['id'])) ?>"><?= icon('user', 15) ?><span><?= e(__('nav.profile')) ?></span></a>
                        <?php if (Config::featureEnabled('clans_enabled')): ?>
                            <a class="dll-dropdown-item" href="<?= e(url('my-clans')) ?>"><?= icon('shield', 15) ?><span><?= e(__('nav.my_clans')) ?></span></a>
                        <?php endif; ?>
                        <a class="dll-dropdown-item" href="<?= e(url('account')) ?>"><?= icon('settings', 15) ?><span><?= e(__('nav.account_settings')) ?></span></a>
                        <a class="dll-dropdown-item" href="<?= e(url('submit')) ?>"><?= icon('send', 15) ?><span><?= e(__('nav.submit_record')) ?></span></a>
                        <?php if ($isStaff): ?>
                            <div class="dll-dropdown-divider"></div>
                            <a class="dll-dropdown-item" href="<?= e(url('admin')) ?>"><?= icon('shield', 15) ?><span><?= e(__('nav.admin')) ?></span></a>
                        <?php endif; ?>
                        <div class="dll-dropdown-divider"></div>
                        <form method="post" action="<?= e(url('logout')) ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <button type="submit" class="dll-dropdown-item"><?= icon('x', 15) ?><span><?= e(__('nav.logout')) ?></span></button>
                        </form>
                    <?php else: ?>
                        <a class="dll-dropdown-item" href="<?= e(url('login')) ?>"><?= icon('user', 15) ?><span><?= e(__('nav.login')) ?></span></a>
                        <a class="dll-dropdown-item" href="<?= e(url('register')) ?>"><?= icon('plus', 15) ?><span><?= e(__('nav.register')) ?></span></a>
                        <?php if (is_local_host()): ?>
                            <div class="dll-dropdown-divider"></div>
                            <a class="dll-dropdown-item" href="<?= e(url('auth/local-profile')) ?>"><?= icon('shield', 15) ?><span><?= e(__('auth.local_profile_btn')) ?></span></a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <button type="button" class="dll-icon-btn dll-icon-only dll-mobile-toggle" id="dll-mobile-toggle" aria-expanded="false" aria-label="<?= e(__('nav.menu')) ?>">
                <?= icon('menu', 18) ?>
            </button>
        </div>
    </div>
</header>

<!-- Mobile / Collapsed Navigation Drawer -->
<div class="dll-mobile-nav" id="dll-mobile-nav" aria-label="Mobile navigation">
    <div class="dll-mobile-group">
        <h4><?= e(__('nav.explore')) ?></h4>
        <div class="dll-mobile-links">
            <a class="dll-mobile-link" href="<?= e(nav_url('list')) ?>"><?= e(__('nav.main_list')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('pending')) ?>"><?= e(__('nav.pending_list')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('upcoming')) ?>"><?= e(__('nav.upcoming')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('stats')) ?>"><?= e(__('nav.stats_viewer')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('packs')) ?>"><?= e(__('nav.packs')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('achievements')) ?>"><?= e(__('profile.tab_achievements')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('clans')) ?>"><?= e(__('nav.clans')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('lists')) ?>"><?= e(__('nav.custom_lists')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('changelog')) ?>"><?= e(__('nav.changelog')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('themes')) ?>"><?= e(__('nav.themes_gallery')) ?></a>
        </div>
    </div>
    <div class="dll-mobile-group">
        <h4><?= e(__('nav.interactive')) ?></h4>
        <div class="dll-mobile-links">
            <a class="dll-mobile-link" href="<?= e(nav_url('higher-lower')) ?>"><?= e(__('nav.higher_lower')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('roulette')) ?>"><?= e(__('nav.roulette')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('wrapped')) ?>"><?= e(__('nav.wrapped')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('todo')) ?>"><?= e(__('nav.todo')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('compare')) ?>"><?= e(__('nav.compare')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('compare-levels')) ?>"><?= e(__('nav.compare_levels')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('time-machine')) ?>"><?= e(__('nav.time_machine')) ?></a>
        </div>
    </div>
    <div class="dll-mobile-group">
        <h4><?= e(__('nav.submit')) ?></h4>
        <div class="dll-mobile-links">
            <a class="dll-mobile-link" href="<?= e(url('submit?type=completion')) ?>"><?= e(__('nav.submit_record')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('submit?type=demon')) ?>"><?= e(__('nav.submit_level')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('submit?type=upcoming')) ?>"><?= e(__('nav.submit_upcoming')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('submit?type=pack')) ?>"><?= e(__('nav.submit_pack')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('submit?type=opinion')) ?>"><?= e(__('nav.submit_opinion')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('submit?type=idea')) ?>"><?= e(__('nav.submit_idea')) ?></a>
        </div>
    </div>
    <div class="dll-mobile-group">
        <h4><?= e(__('nav.info')) ?></h4>
        <div class="dll-mobile-links">
            <a class="dll-mobile-link" href="<?= e(nav_url('guidelines')) ?>"><?= e(__('nav.guidelines')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('api/docs')) ?>"><?= e(__('nav.api_docs')) ?></a>
            <a class="dll-mobile-link" href="<?= e(url('apply')) ?>"><?= e(__('nav.apply_staff')) ?></a>
            <a class="dll-mobile-link" href="<?= e(nav_url('contacts')) ?>"><?= e(__('nav.contacts')) ?></a>
        </div>
    </div>
    <div class="dll-mobile-group">
        <h4><?= e(__('nav.profile')) ?></h4>
        <div class="dll-mobile-links">
            <?php if ($isLoggedIn): ?>
                <a class="dll-mobile-link" href="<?= e(url('players/' . (int) $authUser['id'])) ?>"><?= e(__('nav.profile')) ?></a>
                <a class="dll-mobile-link" href="<?= e(url('my-clans')) ?>"><?= e(__('nav.my_clans')) ?></a>
                <a class="dll-mobile-link" href="<?= e(url('account')) ?>"><?= e(__('nav.account_settings')) ?></a>
            <?php else: ?>
                <a class="dll-mobile-link" href="<?= e(url('login')) ?>"><?= e(__('nav.login')) ?></a>
                <a class="dll-mobile-link" href="<?= e(url('register')) ?>"><?= e(__('nav.register')) ?></a>
            <?php endif; ?>
            <a class="dll-mobile-link" href="<?= e(url('notifications')) ?>"><?= e(__('nav.notifications')) ?></a>
            <?php if ($isStaff): ?>
                <a class="dll-mobile-link" href="<?= e(url('admin')) ?>"><?= e(__('nav.admin')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<main class="dll-main">
    <?= $content ?>
</main>

<footer class="dll-footer">
    <div class="dll-footer-inner">
        <span><?= e($listName) ?> · <?= e((string) Config::get('app.version', '2.2.0')) ?></span>
        <span>
            <a href="<?= e(nav_url('guidelines')) ?>"><?= e(__('nav.guidelines')) ?></a> ·
            <a href="<?= e(nav_url('contacts')) ?>"><?= e(__('nav.contacts')) ?></a> ·
            <a href="<?= e(nav_url('changelog')) ?>"><?= e(__('nav.changelog')) ?></a> ·
            <a href="<?= e(url('api/docs')) ?>"><?= e(__('nav.api_docs')) ?></a> ·
            <a href="<?= e(url('apply')) ?>"><?= e(__('nav.apply_staff')) ?></a>
        </span>
    </div>
</footer>

<!-- Global Command Palette (Ctrl+K) -->
<div class="dll-cmd-modal" id="dll-cmd-modal" role="dialog" aria-modal="true" aria-label="<?= e(__('nav.quick_search')) ?>">
    <div class="dll-cmd-box">
        <div class="dll-cmd-head">
            <?= icon('search', 18) ?>
            <input id="dll-cmd-input" type="search" autocomplete="off" placeholder="<?= e(__('nav.quick_search_placeholder')) ?>">
            <button type="button" class="dll-btn dll-btn-sm" data-close-cmd-palette aria-label="<?= e(__('common.close')) ?>"><?= icon('x', 14) ?></button>
        </div>
        <div class="dll-cmd-results" id="dll-cmd-results"></div>
    </div>
</div>

<!-- Theme, Custom Font & Local Animated Background Drawer -->
<div class="dll-drawer-backdrop" id="dll-drawer-backdrop"></div>
<aside class="dll-drawer" id="dll-theme-drawer" aria-label="<?= e(__('theme.title')) ?>">
    <div class="dll-drawer-head">
        <h2><?= icon('palette', 18) ?> <?= e(__('theme.title')) ?></h2>
        <button type="button" class="dll-btn dll-btn-sm" data-close-theme-drawer aria-label="<?= e(__('common.close')) ?>"><?= icon('x', 14) ?></button>
    </div>

    <div class="dll-drawer-body">
        <section>
            <span class="dll-section-label"><?= e(__('theme.presets')) ?></span>
            <div class="dll-preset-grid">
                <button type="button" class="dll-preset-card" data-theme-pick="dark">
                    <span class="dll-swatch dll-swatch-dark"></span>
                    <span><?= e(__('theme.dark')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="light">
                    <span class="dll-swatch dll-swatch-light"></span>
                    <span><?= e(__('theme.light')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="synthwave">
                    <span class="dll-swatch dll-swatch-synthwave"></span>
                    <span><?= e(__('theme.synthwave')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="cat">
                    <span class="dll-swatch dll-swatch-cat"></span>
                    <span><?= e(__('theme.cat')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="winter">
                    <span class="dll-swatch" style="background: linear-gradient(135deg, #071321, #38bdf8);"></span>
                    <span><?= e(__('theme.winter')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="halloween">
                    <span class="dll-swatch" style="background: linear-gradient(135deg, #120b18, #f97316);"></span>
                    <span><?= e(__('theme.halloween')) ?></span>
                </button>
                <button type="button" class="dll-preset-card" data-theme-pick="neon22">
                    <span class="dll-swatch" style="background: linear-gradient(135deg, #041214, #10b981);"></span>
                    <span><?= e(__('theme.neon22')) ?></span>
                </button>
            </div>
        </section>

        <!-- Font Family + Local Custom Font Upload -->
        <section>
            <span class="dll-section-label"><?= icon('type', 13) ?> <?= e(__('theme.font_label')) ?></span>
            <select id="dll-font-select" class="dll-select" aria-label="<?= e(__('theme.font_label')) ?>">
                <?php foreach (ThemeManager::FONTS as $fKey => $fInfo): ?>
                    <option value="<?= e($fKey) ?>" <?= $font === $fKey ? 'selected' : '' ?>><?= e($fInfo['label']) ?></option>
                <?php endforeach; ?>
            </select>

            <div style="display: grid; gap: 8px; margin-top: 10px;">
                <label class="dll-btn dll-btn-sm" style="justify-content: center; cursor: pointer;">
                    <?= icon('download', 14) ?><span><?= e(__('theme.custom_font_upload')) ?></span>
                    <input id="dll-custom-font-file" type="file" accept=".ttf,.otf,.woff,.woff2,font/ttf,font/otf,font/woff,font/woff2" style="display: none;">
                </label>
                <div style="display: flex; gap: 6px;">
                    <input id="dll-custom-google-font" type="text" class="dll-input" placeholder="<?= e(__('theme.custom_google_font_ph')) ?>" style="font-size: 0.82rem;">
                    <button type="button" id="dll-apply-google-font" class="dll-btn dll-btn-sm"><?= icon('check', 13) ?></button>
                </div>
                <div id="dll-custom-font-status" style="display: none; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.8rem;">
                    <span id="dll-custom-font-name" class="dll-muted"></span>
                    <button type="button" id="dll-clear-custom-font" class="dll-btn dll-btn-sm"><?= icon('x', 12) ?></button>
                </div>
            </div>
        </section>

        <!-- Backgrounds + Local Animated Video/GIF Upload -->
        <section>
            <span class="dll-section-label"><?= e(__('theme.backgrounds')) ?></span>
            <div class="dll-bg-grid-picker">
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="none"><?= e(__('bg.none')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="gd-grid"><?= e(__('bg.gd_grid')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="gradient-mesh"><?= e(__('bg.gradient_mesh')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="particles"><?= e(__('bg.particles')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="parallax-stars"><?= e(__('bg.parallax_stars')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="snow"><?= e(__('bg.snow')) ?></button>
                <button type="button" class="dll-btn dll-btn-sm" data-bg-pick="video"><?= e(__('bg.video')) ?></button>
            </div>

            <div id="dll-video-url-group" style="display: none; margin-top: 10px; gap: 8px;">
                <label class="dll-btn dll-btn-primary dll-btn-sm" style="justify-content: center; cursor: pointer; width: 100%;">
                    <?= icon('image', 14) ?><span><?= e(__('bg.local_media_upload')) ?></span>
                    <input id="dll-bg-local-file" type="file" accept="video/mp4,video/webm,video/ogg,image/gif,image/webp,image/png,image/jpeg" style="display: none;">
                </label>
                <div id="dll-bg-local-status" style="display: none; align-items: center; justify-content: space-between; gap: 8px; font-size: 0.8rem;">
                    <span id="dll-bg-local-name" class="dll-muted"></span>
                    <button type="button" id="dll-clear-local-bg" class="dll-btn dll-btn-sm"><?= icon('x', 12) ?></button>
                </div>
                <input id="dll-video-bg-url" type="url" class="dll-input" placeholder="<?= e(__('bg.video_url_placeholder')) ?>" style="font-size: 0.82rem;">
                <div style="display: flex; align-items: center; gap: 8px; font-size: 0.8rem;">
                    <label for="dll-bg-opacity" class="dll-muted" style="white-space: nowrap;"><?= e(__('bg.media_opacity')) ?></label>
                    <input id="dll-bg-opacity" type="range" min="10" max="90" value="38" style="flex: 1;">
                    <span id="dll-bg-opacity-val" class="dll-muted">38%</span>
                </div>
            </div>
        </section>

        <section>
            <span class="dll-section-label"><?= e(__('theme.customizer')) ?></span>
            <div class="dll-color-grid">
                <?php
                $customFields = [
                    'accent' => __('theme.color_accent'),
                    'bg' => __('theme.color_bg'),
                    'card_bg' => __('theme.color_card'),
                    'text' => __('theme.color_text'),
                    'header_bg' => __('theme.color_header'),
                ];
                foreach ($customFields as $field => $label): ?>
                    <div class="dll-color-row">
                        <label for="custom-color-<?= e($field) ?>"><?= e($label) ?></label>
                        <input id="custom-color-<?= e($field) ?>" type="color" data-custom-color="<?= e($field) ?>">
                        <input type="text" class="dll-input" maxlength="7" data-custom-hex="<?= e($field) ?>" aria-label="<?= e($label) ?> hex">
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section>
            <span class="dll-section-label"><?= e(__('theme.publish_button')) ?></span>
            <div style="display: grid; gap: 10px;">
                <input id="dll-custom-theme-name" type="text" class="dll-input" maxlength="80" placeholder="<?= e(__('theme.custom_name_placeholder')) ?>">
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" id="dll-publish-theme-btn" class="dll-btn dll-btn-primary" style="flex: 1;"><?= e(__('theme.publish_button')) ?></button>
                    <button type="button" id="dll-reset-theme-btn" class="dll-btn"><?= e(__('theme.reset')) ?></button>
                </div>
                <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('themes')) ?>" style="justify-content: center;"><?= icon('sparkles', 14) ?> <?= e(__('nav.themes_gallery')) ?></a>

                <div id="dll-share-output" class="dll-share-output">
                    <small id="dll-share-message" class="dll-muted"></small>
                    <div class="dll-share-row">
                        <input id="dll-share-url" type="text" class="dll-input" readonly>
                        <button type="button" id="dll-copy-share-btn" class="dll-btn dll-btn-sm"><?= e(__('common.copy_link')) ?></button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</aside>

<script src="<?= e(asset('assets/js/theme-engine.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/themed-select.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/share-card.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/i18n.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/navbar.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/banner-hover.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/notifications.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/command-palette.js')) ?>" defer></script>
<script>
if ('serviceWorker' in navigator && location.protocol === 'https:') {
    navigator.serviceWorker.register('<?= e(url('sw.js')) ?>').catch(function () {});
}
</script>
</body>
</html>
