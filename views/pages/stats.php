<?php
declare(strict_types=1);

$activeTab = (string) ($activeTab ?? 'players');
$isDemo = !empty($isDemo);
$demoParam = $isDemo ? '&demo=1' : '';
$players = $playersData['items'] ?? [];
$creators = $creatorsData['items'] ?? [];
$countries = $countriesData['items'] ?? [];
$countriesJson = json_encode(
    $countriesData ?? ['items' => [], 'max_points' => 0],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('stats?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero">
    <h1><?= e(__('stats.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('stats.subtitle')) ?></p>
</section>

<!-- 3 Tabs: Players | Creators | Countries -->
<div class="dll-tabs" role="tablist">
    <a class="dll-tab-btn <?= $activeTab === 'players' ? 'is-active' : '' ?>" href="<?= e(nav_url('stats?tab=players')) ?>">
        <?= icon('users', 15) ?> <?= e(__('stats.tab_players')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeTab === 'creators' ? 'is-active' : '' ?>" href="<?= e(nav_url('stats?tab=creators')) ?>">
        <?= icon('sparkles', 15) ?> <?= e(__('stats.tab_creators')) ?>
    </a>
    <a class="dll-tab-btn <?= $activeTab === 'countries' ? 'is-active' : '' ?>" href="<?= e(nav_url('stats?tab=countries')) ?>">
        <?= icon('globe', 15) ?> <?= e(__('stats.tab_countries')) ?>
    </a>
</div>

<?php if ($activeTab === 'players'): ?>
    <section class="dll-card">
        <form method="get" action="<?= e(url('stats')) ?>" style="display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 16px;">
            <input type="hidden" name="tab" value="players">
            <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
            <input
                type="search"
                name="q"
                class="dll-input"
                style="flex: 1 1 240px;"
                value="<?= e((string) ($searchQuery ?? '')) ?>"
                placeholder="<?= e(__('stats.search_players')) ?>"
            >
            <select name="country" class="dll-select" style="width: auto; min-width: 190px;">
                <option value=""><?= e(__('stats.all_countries')) ?></option>
                <?php foreach (($allCountries ?? []) as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= ($selectedCountry ?? '') === $code ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="dll-btn dll-btn-primary"><?= e(__('filters.apply_filters')) ?></button>
        </form>

        <?php if ($players === []): ?>
            <div class="dll-empty-state">
                <p class="dll-muted"><?= e(__('stats.empty_players')) ?></p>
                <?php if (!$isDemo): ?>
                    <a class="dll-btn dll-btn-primary" href="<?= e(url('stats?tab=players&demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('stats.try_demo_btn')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr>
                            <th><?= e(__('stats.col_rank')) ?></th>
                            <th><?= e(__('stats.col_player')) ?></th>
                            <th><?= e(__('stats.col_hardest')) ?></th>
                            <th><?= e(__('stats.col_points')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($players as $p): ?>
                            <tr>
                                <td><strong>#<?= (int) $p['world_rank'] ?></strong></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 9px;">
                                        <img class="dll-avatar-sm" src="<?= e((string) $p['avatar_url']) ?>" alt="" loading="lazy">
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <?php if (!empty($p['country_code'])): ?>
                                                <?= flag_img((string) $p['country_code'], (string) ($p['country_name'] ?? '')) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($p['clan_tag'])): ?>
                                                <span class="dll-clan-tag">[<?= e((string) $p['clan_tag']) ?>]</span>
                                            <?php endif; ?>
                                            <a href="<?= e((string) $p['url']) ?>" style="font-weight: 700;"><?= e((string) $p['display_name']) ?></a>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($p['hardest_name'])): ?>
                                        <a href="<?= e(url('demons/' . (int) $p['hardest_rank'] . ($isDemo ? '?demo=1' : ''))) ?>">
                                            #<?= (int) $p['hardest_rank'] ?> <?= e((string) $p['hardest_name']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="dll-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="color: var(--accent); font-weight: 800;"><?= e(number_format((float) $p['points'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($activeTab === 'creators'): ?>
    <section class="dll-card">
        <?php if ($creators === []): ?>
            <div class="dll-empty-state">
                <p class="dll-muted"><?= e(__('stats.empty_creators')) ?></p>
                <?php if (!$isDemo): ?>
                    <a class="dll-btn dll-btn-primary" href="<?= e(url('stats?tab=creators&demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('stats.try_demo_btn')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr>
                            <th><?= e(__('stats.col_rank')) ?></th>
                            <th><?= e(__('stats.col_creator')) ?></th>
                            <th><?= e(__('stats.col_levels')) ?></th>
                            <th><?= e(__('stats.col_top_level')) ?></th>
                            <th><?= e(__('stats.col_creator_score')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($creators as $c): ?>
                            <tr>
                                <td><strong>#<?= (int) $c['rank'] ?></strong></td>
                                <td>
                                    <?php if (!empty($c['user_id'])): ?>
                                        <a href="<?= e(url('players/' . (int) $c['user_id'] . ($isDemo ? '?demo=1' : ''))) ?>" style="font-weight: 700;"><?= e((string) $c['name']) ?></a>
                                    <?php else: ?>
                                        <a href="<?= e(url('creators/' . rawurlencode((string) $c['name']) . ($isDemo ? '?demo=1' : ''))) ?>" style="font-weight: 700;">
                                            <?= e((string) $c['name']) ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= (int) $c['total_levels'] ?></strong>
                                    <span class="dll-muted" style="font-size: 0.82rem;">
                                        (<?= (int) $c['main_count'] ?> / <?= (int) $c['extended_count'] ?> / <?= (int) $c['legacy_count'] ?>)
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= e(url('demons/' . (int) $c['top_level_rank'] . ($isDemo ? '?demo=1' : ''))) ?>">
                                        #<?= (int) $c['top_level_rank'] ?> <?= e((string) $c['top_level_name']) ?>
                                    </a>
                                </td>
                                <td style="color: var(--accent); font-weight: 800;"><?= e(number_format((float) $c['creator_score'], 1)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php else: ?>
    <!-- Countries Tab: Interactive Blue Heatmap World Map SVG + Country Leaderboard -->
    <section class="dll-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 6px;"><?= e(__('stats.map_title')) ?></h2>
        <p class="dll-muted" style="margin: 0 0 14px; font-size: 0.88rem;"><?= e(__('stats.map_hint')) ?></p>

        <div class="dll-map-shell" id="dll-world-map-shell">
            <div class="dll-map-controls">
                <button type="button" id="dll-map-hd-toggle" class="dll-btn dll-btn-sm" title="Load full 180+ country HD GeoJSON map"><?= icon('map', 13) ?> HD</button>
                <button type="button" id="dll-map-zoom-in" class="dll-btn dll-btn-sm" title="<?= e(__('stats.map_zoom_in')) ?>">+</button>
                <button type="button" id="dll-map-zoom-out" class="dll-btn dll-btn-sm" title="<?= e(__('stats.map_zoom_out')) ?>">−</button>
                <button type="button" id="dll-map-zoom-reset" class="dll-btn dll-btn-sm"><?= e(__('stats.map_reset')) ?></button>
            </div>
            <div class="dll-map-tooltip" id="dll-map-tooltip"></div>
            <div class="dll-map-viewport">
                <svg id="dll-world-map-svg" class="dll-map-svg" viewBox="0 0 1000 500" role="img" aria-label="<?= e(__('stats.map_title')) ?>"></svg>
            </div>
            <div class="dll-map-legend">
                <span><?= e(__('stats.map_low')) ?> (0)</span>
                <div class="dll-map-legend-bar" aria-hidden="true"></div>
                <span><?= e(__('stats.map_high')) ?> (<?= e(number_format((float) ($countriesData['max_points'] ?? 0), 0)) ?> pts)</span>
            </div>
        </div>

        <div id="dll-country-detail"></div>

        <?php if ($countries === []): ?>
            <div class="dll-empty-state">
                <p class="dll-muted"><?= e(__('stats.empty_countries')) ?></p>
                <?php if (!$isDemo): ?>
                    <a class="dll-btn dll-btn-primary" href="<?= e(url('stats?tab=countries&demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('stats.try_demo_btn')) ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr>
                            <th><?= e(__('stats.col_rank')) ?></th>
                            <th><?= e(__('stats.col_country')) ?></th>
                            <th><?= e(__('stats.col_players_count')) ?></th>
                            <th><?= e(__('stats.col_best_player')) ?></th>
                            <th><?= e(__('stats.col_points')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($countries as $c): ?>
                            <tr style="cursor: pointer;" data-country-row="<?= e((string) $c['country_code']) ?>" data-country-name="<?= e((string) $c['country_name']) ?>">
                                <td><strong>#<?= (int) $c['rank'] ?></strong></td>
                                <td><strong><?= flag_img((string) $c['country_code'], (string) $c['country_name']) ?> <?= e((string) $c['country_name']) ?></strong></td>
                                <td><?= (int) $c['player_count'] ?></td>
                                <td><?= e((string) $c['best_player_name']) ?></td>
                                <td style="color: var(--accent); font-weight: 800;"><?= e(number_format((float) $c['total_points'], 2)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <script>
        window.DLL_COUNTRIES_DATA = <?= $countriesJson ?: '{"items":[],"max_points":0}' ?>;
    </script>
    <script src="<?= e(asset('assets/js/world-map.js')) ?>" defer></script>
<?php endif; ?>
