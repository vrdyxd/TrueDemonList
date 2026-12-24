<?php
declare(strict_types=1);

use App\Core\Config;

$listName = (string) Config::get('list.name', 'True DemonList');
$brandAccent = (string) Config::get('list.colors.accent', '#6366f1');
$mainLimit = (int) Config::get('list.tiers.main_limit', 75);
$extendedLimit = (int) Config::get('list.tiers.extended_limit', 150);
?>

<?php if (!empty($sharedTheme)): ?>
    <div class="dll-shared-banner">
        <div>
            <strong><?= e(__('theme.shared_banner', ['name' => (string) $sharedTheme['name']])) ?></strong>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" id="dll-save-shared-theme-btn" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= e(__('theme.apply_shared')) ?>
            </button>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('')) ?>"><?= e(__('common.reset')) ?></a>
        </div>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero">
    <span class="dll-badge"><?= e(__('foundation.badge')) ?></span>
    <h1><?= e($listName) ?></h1>
    <p class="dll-muted" style="max-width: 72ch; margin: 0 0 20px;">
        <?= e(__('foundation.subtitle')) ?>
    </p>
    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
        <button type="button" class="dll-btn dll-btn-primary" data-open-theme-drawer>
            <?= icon('palette', 16) ?> <?= e(__('foundation.theme_playground')) ?>
        </button>
        <a class="dll-btn" href="<?= e(url('api/health')) ?>" target="_blank" rel="noopener">
            GET /api/health
        </a>
    </div>
</section>

<section class="dll-grid dll-grid-3" style="margin-bottom: 20px;">
    <article class="dll-card">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <h3 style="margin: 0;"><?= e(__('foundation.db_status')) ?></h3>
            <span class="dll-status-dot <?= !empty($dbConnected) ? 'is-ok' : '' ?>"></span>
        </div>
        <p class="dll-muted" style="margin: 10px 0 0; font-size: 0.9rem;">
            <?php if (!empty($dbConnected)): ?>
                <?= e(__('foundation.db_connected', ['count' => (int) ($appliedCount ?? 0)])) ?>
            <?php else: ?>
                <?= e(__('foundation.db_not_configured')) ?>
            <?php endif; ?>
        </p>
    </article>

    <article class="dll-card">
        <h3 style="margin: 0;"><?= e(__('foundation.hosting_mode')) ?></h3>
        <p class="dll-muted" style="margin: 10px 0 0; font-size: 0.9rem;">
            <?= e(Config::isInfinityFreeMode() ? __('foundation.hosting_if_on') : __('foundation.hosting_if_off')) ?>
        </p>
        <div style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 6px;">
            <span class="dll-pill">AJAX: <?= (int) hosting_limit('ajax_page_size', 25) ?>/page</span>
            <span class="dll-pill">Cache: <?= hosting_limit('enable_file_cache', true) ? (int) hosting_limit('cache_ttl_seconds', 120) . 's' : 'off' ?></span>
            <span class="dll-pill">Avatars: <?= e((string) config('hosting.avatars.mode', 'external_url')) ?></span>
        </div>
    </article>

    <article class="dll-card">
        <h3 style="margin: 0;"><?= e(__('foundation.branding_card')) ?></h3>
        <p class="dll-muted" style="margin: 10px 0 0; font-size: 0.9rem;">
            <?= e(__('foundation.branding_desc')) ?>
        </p>
        <div style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 6px;">
            <span class="dll-pill">Main: 1–<?= $mainLimit ?></span>
            <span class="dll-pill">Ext: <?= $mainLimit + 1 ?>–<?= $extendedLimit ?></span>
            <span class="dll-pill"><?= e($brandAccent) ?></span>
        </div>
    </article>
</section>

<section class="dll-grid dll-grid-2">
    <article class="dll-card">
        <h3 style="margin: 0;"><?= e(__('foundation.migrations_card')) ?></h3>
        <ul class="dll-kv-list">
            <?php foreach (($migrationStatus ?? []) as $row): ?>
                <li class="dll-kv-item">
                    <code><?= e((string) $row['version']) ?>.sql</code>
                    <span class="dll-pill <?= !empty($row['applied']) ? 'is-success' : 'is-warn' ?>">
                        <?= !empty($row['applied']) ? 'APPLIED' : 'PENDING' ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </article>

    <article class="dll-card">
        <h3 style="margin: 0;"><?= e(__('foundation.routes_card')) ?></h3>
        <ul class="dll-kv-list">
            <li class="dll-kv-item"><code>/</code><span class="dll-pill is-success">Phase 1–2</span></li>
            <li class="dll-kv-item"><code>/demons/:rank</code><span class="dll-pill">Phase 2</span></li>
            <li class="dll-kv-item"><code>/stats</code> · <code>/players/:id</code><span class="dll-pill">Phase 3</span></li>
            <li class="dll-kv-item"><code>/clans</code> · <code>/lists</code> · <code>/notifications</code><span class="dll-pill">Phase 4</span></li>
            <li class="dll-kv-item"><code>/admin</code> · <code>/api/*</code><span class="dll-pill">Phase 5</span></li>
            <li class="dll-kv-item"><code>/theme/:slug</code><span class="dll-pill is-success">Live</span></li>
        </ul>
    </article>
</section>
