<?php
declare(strict_types=1);

$tabs = (array) ($profile['tabs'] ?? []);
$completed = (array) ($tabs['completed'] ?? []);
$verified = (array) ($tabs['verified'] ?? []);
$created = (array) ($tabs['created'] ?? []);
$packsDone = (array) ($tabs['packs_completed'] ?? []);
$packsProg = (array) ($tabs['packs_in_progress'] ?? []);
$lists = (array) ($tabs['lists'] ?? []);
$achievements = (array) ($tabs['achievements'] ?? []);
$tags = (array) ($tabs['tags'] ?? []);
$recommended = (array) ($tabs['recommended'] ?? []);
$calcJson = json_encode(
    $tabs['calculator'] ?? ['current_points' => 0, 'uncompleted_levels' => [], 'leaderboard' => []],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$isOwn = !empty($profile['is_own_profile']);
$isDemo = !empty($isDemo);
$isCreatorAccount = !empty($profile['is_creator_account']);
$defaultTab = (string) ($profile['default_tab'] ?? 'completed');
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('stats?tab=players&demo=1')) ?>"><?= icon('chevron-left', 14) ?> <?= e(__('nav.stats_viewer')) ?></a>
    </div>
<?php endif; ?>

<div class="dll-profile-layout">
    <!-- Left Sidebar: Avatar, Flag, Nick + [CLAN] + Active Achievement, Bio, Socials, Hardest, Points, World/Country Rank -->
    <aside class="dll-profile-sidebar">
        <section class="dll-card dll-profile-header">
            <img class="dll-avatar-lg" src="<?= e((string) $profile['avatar_url']) ?>" alt="<?= e((string) $profile['display_name']) ?>">

            <div class="dll-player-name-row">
                <?php if (!empty($profile['country_code'])): ?>
                    <?= flag_img((string) $profile['country_code'], (string) ($profile['country_name'] ?? ''), 26) ?>
                <?php endif; ?>
                <?php if (!empty($profile['primary_clan'])): ?>
                    <a class="dll-clan-tag" href="<?= e(url('clans/' . rawurlencode((string) $profile['primary_clan']['slug']))) ?>">
                        [<?= e((string) $profile['primary_clan']['tag']) ?>]
                    </a>
                <?php endif; ?>
                <h1><?= e((string) $profile['display_name']) ?></h1>
            </div>

            <small class="dll-muted">
                @<?= e((string) $profile['username']) ?>
                <?= !empty($profile['country_name']) ? ' · ' . e((string) $profile['country_name']) : '' ?>
                <?= !empty($profile['subdivision_name']) ? ' (' . e((string) $profile['subdivision_name']) . ')' : '' ?>
            </small>

            <?php if (!empty($profile['active_achievement'])): ?>
                <div class="dll-ach-pill" style="background: <?= e((string) ($profile['active_achievement']['color'] ?? '#6366f1')) ?>;">
                    <?php if (!empty($profile['active_achievement']['image_url'])): ?>
                        <img src="<?= e((string) $profile['active_achievement']['image_url']) ?>" alt="">
                    <?php endif; ?>
                    <span><?= icon('star', 12) ?> <?= e((string) $profile['active_achievement']['name']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['staff_badges'])): ?>
                <div class="dll-badge-strip">
                    <?php foreach ((array) $profile['staff_badges'] as $badge): ?>
                        <span class="dll-staff-badge" style="background: <?= e((string) $badge['color']) ?>; color: <?= e((string) $badge['text_color']) ?>;" title="<?= e((string) ($badge['description'] ?? '')) ?>">
                            <?php if (!empty($badge['image_url'])): ?>
                                <img src="<?= e(asset((string) $badge['image_url'])) ?>" alt="">
                            <?php endif; ?>
                            <?= e((string) $badge['name']) ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['bio'])): ?>
                <p class="dll-muted" style="margin: 4px 0 0; font-size: 0.88rem;"><?= e((string) $profile['bio']) ?></p>
            <?php endif; ?>

            <!-- Public Socials & Contacts (Telegram, VK, Discord Modal, YouTube, Twitch, X — NO GD profile) -->
            <?php if (!empty($profile['socials']) || !empty($profile['discord_username'])): ?>
                <div class="dll-social-chips">
                    <?php foreach ((array) ($profile['socials'] ?? []) as $soc): ?>
                        <?php $sIcon = (string) ($soc['icon'] ?? 'external'); ?>
                        <a class="dll-btn dll-btn-sm" href="<?= e((string) $soc['url']) ?>" target="_blank" rel="noopener noreferrer">
                            <?= icon($sIcon, 14) ?> <span><?= e((string) $soc['type']) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (!empty($profile['discord_username'])): ?>
                        <button
                            type="button"
                            class="dll-btn dll-btn-sm"
                            data-open-profile-discord="<?= e((string) $profile['discord_username']) ?>"
                            title="Discord"
                        >
                            <?= icon('discord', 15) ?> <span>Discord</span>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['pinned_levels']) || !empty($profile['featured_video_embed'])): ?>
                <div style="width: 100%; margin-top: 8px; padding-top: 10px; border-top: 1px solid var(--card-border); text-align: left;">
                    <span class="dll-section-label"><?= icon('star', 13) ?> <?= e(__('profile.showcase')) ?></span>
                    <?php if (!empty($profile['pinned_levels'])): ?>
                        <div style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
                            <?php foreach ((array) $profile['pinned_levels'] as $plv): ?>
                                <a class="dll-pill" href="<?= e((string) $plv['url']) ?>">#<?= (int) $plv['position'] ?> <?= e((string) $plv['name']) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($profile['featured_video_embed'])): ?>
                        <div style="aspect-ratio: 16/9; border-radius: 10px; overflow: hidden; background: #000;">
                            <iframe src="<?= e((string) $profile['featured_video_embed']) ?>" style="width:100%;height:100%;border:0;" loading="lazy" allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div style="display: flex; flex-wrap: wrap; gap: 6px; width: 100%; margin-top: 8px;">
                <?php if ($isOwn): ?>
                    <a class="dll-btn dll-btn-primary dll-btn-sm" style="flex: 1;" href="<?= e(url('account')) ?>">
                        <?= icon('settings', 14) ?> <?= e(__('profile.edit_profile')) ?>
                    </a>
                <?php endif; ?>
                <?php if (!$isCreatorAccount): ?>
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        style="flex: 1;"
                        data-share-card-player="<?= e((string) json_encode([
                            'name' => (string) $profile['display_name'],
                            'clan' => !empty($profile['primary_clan']['tag']) ? (string) $profile['primary_clan']['tag'] : '',
                            'country' => (string) ($profile['country_name'] ?? ''),
                            'subdivision' => (string) ($profile['subdivision_name'] ?? ''),
                            'avatar' => (string) ($profile['avatar_url'] ?? ''),
                            'points' => number_format((float) $profile['points'], 2),
                            'rank' => !empty($profile['world_rank']) ? '#' . (int) $profile['world_rank'] : '—',
                            'hardest' => !empty($profile['hardest']) ? '#' . (int) $profile['hardest']['position'] . ' ' . (string) $profile['hardest']['name'] : '—',
                            'completed' => (int) ($tabs['completed_total'] ?? 0),
                            'site' => (string) \App\Core\Config::get('list.name', 'True DemonList'),
                        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                    >
                        <?= icon('camera', 14) ?> <span><?= e(__('tools.png_card')) ?></span>
                    </button>
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        style="flex: 1;"
                        data-copy-text="<?= e(\App\Core\Config::publicUrl('overlay/player/' . (int) $profile['id'])) ?>"
                        data-copy-msg="<?= e(__('tools.obs_copied')) ?>"
                        title="<?= e(__('tools.obs_widget')) ?>"
                    >
                        <?= icon('tv', 14) ?> <span>OBS</span>
                    </button>
                    <a
                        class="dll-btn dll-btn-sm"
                        style="flex: 1;"
                        href="<?= e(url('wrapped?player=' . rawurlencode((string) $profile['username']) . ($isDemo ? '&demo=1' : ''))) ?>"
                        title="<?= e(__('wrapped.title')) ?>"
                    >
                        <?= icon('sparkles', 14) ?> <span>Wrapped</span>
                    </a>
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        style="flex: 1;"
                        data-copy-text="<?= e(\App\Core\Config::publicUrl('badge/player/' . (int) $profile['id'] . '.svg')) ?>"
                        data-copy-msg="<?= e(__('tools.svg_copied')) ?>"
                        title="<?= e(__('tools.svg_badge')) ?>"
                    >
                        <?= icon('link', 14) ?> <span>SVG</span>
                    </button>
                <?php endif; ?>
            </div>
        </section>

        <!-- Key Stats Grid: Hardest | Points | World Rank | Country Rank -->
        <section class="dll-card" style="padding: 16px;">
            <div class="dll-stat-boxes">
                <div class="dll-stat-box" style="grid-column: 1 / -1;">
                    <small><?= e($isCreatorAccount ? __('stats.col_top_level') : __('profile.hardest')) ?></small>
                    <?php if (!empty($profile['hardest'])): ?>
                        <a href="<?= e((string) $profile['hardest']['url']) ?>" style="font-weight: 800; font-size: 1.08rem;">
                            #<?= (int) $profile['hardest']['position'] ?> <?= e((string) $profile['hardest']['name']) ?>
                        </a>
                    <?php else: ?>
                        <strong>—</strong>
                    <?php endif; ?>
                </div>

                <div class="dll-stat-box">
                    <small><?= e($isCreatorAccount ? __('stats.col_creator_score') : __('profile.points')) ?></small>
                    <strong style="color: var(--accent);"><?= e(number_format((float) $profile['points'], 2)) ?></strong>
                </div>

                <div class="dll-stat-box">
                    <small><?= e($isCreatorAccount ? __('stats.col_rank') : __('profile.world_rank')) ?></small>
                    <strong><?= !empty($profile['world_rank']) ? '#' . (int) $profile['world_rank'] : '—' ?></strong>
                </div>

                <?php if (!$isCreatorAccount): ?>
                    <div class="dll-stat-box" style="grid-column: 1 / -1;">
                        <small><?= e(__('profile.country_rank')) ?></small>
                        <strong style="display: inline-flex; align-items: center; gap: 6px; justify-content: center;">
                            <?php if (!empty($profile['country_rank'])): ?>
                                <?= !empty($profile['country_code']) ? flag_img((string) $profile['country_code'], (string) ($profile['country_name'] ?? '')) : '' ?>
                                <span>#<?= (int) $profile['country_rank'] ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </strong>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </aside>

    <!-- Right Panel: ALL 7 Tabs -->
    <div style="min-width: 0;">
        <div class="dll-tabs" role="tablist">
            <button type="button" class="dll-tab-btn <?= $defaultTab === 'completed' ? 'is-active' : '' ?>" data-profile-tab="completed">
                <?= icon('check', 14) ?> <?= e(__('profile.tab_completed')) ?> (<?= (int) ($tabs['completed_total'] ?? 0) ?>)
            </button>
            <button type="button" class="dll-tab-btn <?= $defaultTab === 'created' ? 'is-active' : '' ?>" data-profile-tab="created">
                <?= icon('sparkles', 14) ?> <?= e(__('profile.tab_created')) ?> (<?= count($created) ?>)
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="packs">
                <?= icon('package', 14) ?> <?= e(__('profile.tab_packs')) ?> (<?= count($packsDone) ?>)
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="lists">
                <?= icon('list', 14) ?> <?= e(__('profile.tab_lists')) ?> (<?= count($lists) ?>)
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="achievements">
                <?= icon('trophy', 14) ?> <?= e(__('profile.tab_achievements')) ?> (<?= count($achievements) ?>)
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="calculator">
                <?= icon('chart', 14) ?> <?= e(__('profile.tab_calculator')) ?>
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="tags">
                <?= icon('tag', 14) ?> <?= e(__('profile.tab_tags')) ?>
            </button>
            <button type="button" class="dll-tab-btn" data-profile-tab="recommended">
                <?= icon('star', 14) ?> <?= e(__('profile.tab_recommended')) ?> (<?= count($recommended) ?>)
            </button>
        </div>

        <!-- TAB 1: Completed (Main / Extended / Legacy + Completed / Verified sub-tabs, format "#2 Acheron") -->
        <section class="dll-card dll-tab-panel <?= $defaultTab === 'completed' ? 'is-active' : '' ?>" data-profile-panel="completed">
            <div class="dll-tabs" style="margin-bottom: 14px;">
                <button type="button" class="dll-tab-btn is-active" data-comp-subtab="completed">
                    <?= e(__('profile.completed')) ?>
                </button>
                <button type="button" class="dll-tab-btn" data-comp-subtab="verified">
                    <?= e(__('profile.verified')) ?> (<?= (int) ($tabs['verified_total'] ?? 0) ?>)
                </button>
            </div>

            <div class="dll-tab-panel is-active" data-comp-subpanel="completed">
                <?php
                $tierTitles = [
                    'main' => __('list.tier_main_badge'),
                    'extended' => __('list.tier_extended_badge'),
                    'advanced' => __('list.tier_advanced_badge'),
                    'unbounded' => __('list.tier_unbounded_badge'),
                    'legacy' => __('list.tier_unbounded_badge'),
                    'progress' => __('profile.progress_runs'),
                ];
                $anyCompleted = false;
                foreach ($tierTitles as $tierKey => $tierLabel):
                    $group = (array) ($completed[$tierKey] ?? []);
                    if ($group === []) continue;
                    $anyCompleted = true;
                ?>
                    <div class="dll-tier-section">
                        <h3><?= e($tierLabel) ?></h3>
                        <div class="dll-completed-grid">
                            <?php foreach ($group as $item): ?>
                                <a class="dll-completed-pill" href="<?= e((string) $item['url']) ?>">
                                    <span class="dll-pos">#<?= (int) $item['position'] ?></span>
                                    <span><?= e((string) $item['name']) ?></span>
                                    <?php if (!empty($item['is_verification'])): ?>
                                        <span class="dll-pill" style="padding: 1px 6px; font-size: 0.7rem;" title="<?= e(__('level.verifier')) ?>">V</span>
                                    <?php endif; ?>
                                    <?php if ($tierKey === 'progress'): ?>
                                        <span class="dll-pts"><?= (int) $item['progress'] ?>%</span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$anyCompleted): ?>
                    <p class="dll-muted"><?= e(__('profile.no_completions')) ?></p>
                <?php endif; ?>
            </div>

            <div class="dll-tab-panel" data-comp-subpanel="verified">
                <?php
                $anyVer = false;
                foreach ([
                    'main' => __('list.tier_main_badge'),
                    'extended' => __('list.tier_extended_badge'),
                    'advanced' => __('list.tier_advanced_badge'),
                    'unbounded' => __('list.tier_unbounded_badge'),
                    'legacy' => __('list.tier_unbounded_badge'),
                ] as $tierKey => $tierLabel):
                    $group = (array) ($verified[$tierKey] ?? []);
                    if ($group === []) continue;
                    $anyVer = true;
                ?>
                    <div class="dll-tier-section">
                        <h3><?= e($tierLabel) ?></h3>
                        <div class="dll-completed-grid">
                            <?php foreach ($group as $item): ?>
                                <a class="dll-completed-pill" href="<?= e((string) $item['url']) ?>">
                                    <span class="dll-pos">#<?= (int) $item['position'] ?></span>
                                    <span><?= e((string) $item['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$anyVer): ?>
                    <p class="dll-muted"><?= e(__('profile.no_completions')) ?></p>
                <?php endif; ?>
            </div>
        </section>

        <!-- TAB 2: Created -->
        <section class="dll-card dll-tab-panel <?= $defaultTab === 'created' ? 'is-active' : '' ?>" data-profile-panel="created">
            <?php if ($created === []): ?>
                <p class="dll-muted"><?= e(__('profile.no_created')) ?></p>
            <?php else: ?>
                <div class="dll-completed-grid">
                    <?php foreach ($created as $lv): ?>
                        <a class="dll-completed-pill" href="<?= e((string) $lv['url']) ?>">
                            <span class="dll-pos">#<?= (int) $lv['position'] ?></span>
                            <span><?= e((string) $lv['name']) ?></span>
                            <span class="dll-pts"><?= e((string) $lv['role']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- TAB 3: Packs -->
        <section class="dll-card dll-tab-panel" data-profile-panel="packs">
            <?php if ($packsDone === [] && $packsProg === []): ?>
                <p class="dll-muted"><?= e(__('profile.no_packs')) ?></p>
            <?php else: ?>
                <?php foreach ($packsDone as $pack): ?>
                    <div class="dll-card" style="margin-bottom: 12px; border-left: 4px solid <?= e((string) ($pack['color'] ?? '#6366f1')) ?>;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                            <strong><?= e((string) $pack['name']) ?></strong>
                            <span class="dll-pill is-success"><?= icon('check', 13) ?> <?= e(__('packs.completed_badge')) ?></span>
                        </div>
                        <div class="dll-completed-grid" style="margin-top: 10px;">
                            <?php foreach ((array) ($pack['levels'] ?? []) as $pl): ?>
                                <a class="dll-completed-pill" href="<?= e((string) $pl['url']) ?>">
                                    <span class="dll-pos">#<?= (int) $pl['position'] ?></span>
                                    <span><?= e((string) $pl['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($packsProg !== []): ?>
                    <h3 style="margin: 18px 0 10px;"><?= e(__('profile.packs_in_progress')) ?></h3>
                    <?php foreach ($packsProg as $pack): ?>
                        <div class="dll-kv-item" style="margin-bottom: 8px;">
                            <strong><?= e((string) $pack['name']) ?></strong>
                            <span class="dll-pill"><?= (int) $pack['completed_count'] ?> / <?= (int) $pack['total_count'] ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <!-- TAB 4: Custom Lists -->
        <section class="dll-card dll-tab-panel" data-profile-panel="lists">
            <?php if ($lists === []): ?>
                <p class="dll-muted"><?= e(__('profile.no_lists')) ?></p>
            <?php else: ?>
                <ul class="dll-kv-list" style="margin-top: 0;">
                    <?php foreach ($lists as $cl): ?>
                        <li class="dll-kv-item">
                            <div>
                                <a href="<?= e(url('lists/' . rawurlencode((string) $cl['slug']))) ?>" style="font-weight: 700;">
                                    <?= e((string) $cl['title']) ?>
                                </a>
                                <?php if (!empty($cl['description'])): ?>
                                    <div class="dll-muted" style="font-size: 0.82rem;"><?= e((string) $cl['description']) ?></div>
                                <?php endif; ?>
                            </div>
                            <span class="dll-pill"><?= (int) ($cl['levels_count'] ?? 0) ?> levels</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <!-- TAB 5: Achievements (Pick 1 Active Badge) -->
        <section class="dll-card dll-tab-panel" data-profile-panel="achievements">
            <?php if ($achievements === []): ?>
                <p class="dll-muted"><?= e(__('profile.no_achievements')) ?></p>
            <?php else: ?>
                <div class="dll-ach-grid">
                    <?php foreach ($achievements as $ach): ?>
                        <div class="dll-ach-card <?= !empty($ach['is_active']) ? 'is-active' : '' ?>">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php if (!empty($ach['image_url'])): ?>
                                    <img src="<?= e((string) $ach['image_url']) ?>" alt="" style="width: 40px; height: 40px; border-radius: 10px; object-fit: cover;">
                                <?php else: ?>
                                    <span style="width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: <?= e((string) ($ach['color'] ?? '#6366f1')) ?>; color: #fff;"><?= icon('star', 18) ?></span>
                                <?php endif; ?>
                                <div>
                                    <strong><?= e((string) $ach['name']) ?></strong>
                                    <div class="dll-muted" style="font-size: 0.78rem;"><?= e(substr((string) ($ach['granted_at'] ?? ''), 0, 10)) ?></div>
                                </div>
                            </div>
                            <?php if (!empty($ach['description'])): ?>
                                <p class="dll-muted" style="margin: 0; font-size: 0.84rem;"><?= e((string) $ach['description']) ?></p>
                            <?php endif; ?>
                            <?php if ($isOwn && !$isDemo): ?>
                                <?php if (!empty($ach['is_active'])): ?>
                                    <button type="button" class="dll-btn dll-btn-sm" data-set-active-ach="0"><?= e(__('profile.clear_active_badge')) ?></button>
                                <?php else: ?>
                                    <button type="button" class="dll-btn dll-btn-primary dll-btn-sm" data-set-active-ach="<?= (int) $ach['id'] ?>"><?= e(__('profile.set_active_badge')) ?></button>
                                <?php endif; ?>
                            <?php elseif (!empty($ach['is_active'])): ?>
                                <span class="dll-pill is-success"><?= e(__('profile.active_badge_label')) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- TAB 6: Calculator & "Path to Top-X" -->
        <section class="dll-card dll-tab-panel" data-profile-panel="calculator">
            <h2 style="margin: 0 0 6px;"><?= e(__('profile.calc_simulator_title')) ?></h2>
            <p class="dll-muted" style="margin: 0 0 14px; font-size: 0.88rem;"><?= e(__('profile.calc_simulator_desc')) ?></p>

            <div class="dll-calc-summary">
                <div class="dll-stat-box">
                    <small><?= e(__('profile.calc_current_pts')) ?></small>
                    <strong><?= e(number_format((float) $profile['points'], 2)) ?></strong>
                </div>
                <div class="dll-stat-box">
                    <small><?= e(__('profile.calc_gain_pts')) ?></small>
                    <strong id="dll-calc-gain" style="color: var(--success);">+0.00</strong>
                </div>
                <div class="dll-stat-box">
                    <small><?= e(__('profile.calc_new_pts')) ?></small>
                    <strong id="dll-calc-new" style="color: var(--accent);"><?= e(number_format((float) $profile['points'], 2)) ?></strong>
                </div>
                <div class="dll-stat-box">
                    <small><?= e(__('profile.calc_projected_rank')) ?></small>
                    <strong id="dll-calc-rank"><?= !empty($profile['world_rank']) ? '#' . (int) $profile['world_rank'] : '—' ?></strong>
                </div>
            </div>

            <input id="dll-calc-search" type="search" class="dll-input" placeholder="<?= e(__('profile.calc_search_levels')) ?>">
            <div id="dll-calc-list" class="dll-calc-list"></div>

            <hr style="border: 0; border-top: 1px solid var(--card-border); margin: 22px 0;">

            <h2 style="margin: 0 0 10px; display: flex; align-items: center; gap: 8px;"><?= icon('target', 18) ?> <span><?= e(__('profile.calc_path_title')) ?></span></h2>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: end;">
                <div class="dll-field" style="width: 180px;">
                    <label for="dll-path-target"><?= e(__('profile.calc_target_rank')) ?></label>
                    <input id="dll-path-target" type="number" min="1" value="<?= max(1, ((int) ($profile['world_rank'] ?? 10)) - 1) ?>" class="dll-input">
                </div>
                <div class="dll-field" style="flex: 1 1 220px;">
                    <label for="dll-path-strategy"><?= e(__('profile.calc_strategy')) ?></label>
                    <select id="dll-path-strategy" class="dll-select">
                        <option value="fewest"><?= e(__('profile.calc_strategy_fewest')) ?></option>
                        <option value="easiest"><?= e(__('profile.calc_strategy_easiest')) ?></option>
                    </select>
                </div>
            </div>
            <div id="dll-path-output"></div>
        </section>

        <!-- TAB 7: Tag Analysis Bar Chart -->
        <section class="dll-card dll-tab-panel" data-profile-panel="tags">
            <h2 style="margin: 0 0 12px;"><?= e(__('profile.tags_title')) ?></h2>

            <?php if ($tags === []): ?>
                <p class="dll-muted"><?= e(__('profile.tags_empty')) ?></p>
            <?php else: ?>
                <div class="dll-tabs" style="margin-bottom: 12px;">
                    <button type="button" class="dll-tab-btn is-active" data-tag-cat-filter="all"><?= e(__('profile.tags_all')) ?></button>
                    <button type="button" class="dll-tab-btn" data-tag-cat-filter="gameplay"><?= e(__('list.tag_cat_gameplay')) ?></button>
                    <button type="button" class="dll-tab-btn" data-tag-cat-filter="mode"><?= e(__('list.tag_cat_mode')) ?></button>
                    <button type="button" class="dll-tab-btn" data-tag-cat-filter="length"><?= e(__('list.tag_cat_length')) ?></button>
                    <button type="button" class="dll-tab-btn" data-tag-cat-filter="version"><?= e(__('list.tag_cat_version')) ?></button>
                </div>

                <?php $maxTagCount = max(1, (int) ($tags[0]['count'] ?? 1)); ?>
                <div class="dll-tag-chart">
                    <?php foreach ($tags as $tg): ?>
                        <?php $barW = min(100, round(((int) $tg['count'] / $maxTagCount) * 100, 1)); ?>
                        <div class="dll-tag-bar-row" data-tag-bar-cat="<?= e((string) $tg['category']) ?>">
                            <span style="font-weight: 700; display: flex; align-items: center; gap: 6px;">
                                <span class="dll-tag-dot" style="background: <?= e((string) $tg['color']) ?>"></span>
                                <?= e((string) $tg['name']) ?>
                            </span>
                            <div class="dll-tag-bar-track">
                                <div class="dll-tag-bar-fill" style="width: <?= $barW ?>%; background: <?= e((string) $tg['color']) ?>;"></div>
                            </div>
                            <span class="dll-muted" style="text-align: right; font-weight: 700;">
                                <?= (int) $tg['count'] ?> (<?= e((string) $tg['percent']) ?>%)
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- TAB 8: Recommended Levels -->
        <section class="dll-card dll-tab-panel" data-profile-panel="recommended">
            <h2 style="margin: 0 0 6px;"><?= icon('star', 18) ?> <?= e(__('profile.rec_title')) ?></h2>
            <p class="dll-muted" style="margin: 0 0 16px; font-size: 0.88rem;"><?= e(__('profile.rec_subtitle')) ?></p>

            <?php if ($recommended === []): ?>
                <p class="dll-muted"><?= e(__('profile.rec_empty')) ?></p>
            <?php else: ?>
                <div class="dll-grid dll-grid-2">
                    <?php foreach ($recommended as $rec): ?>
                        <a class="dll-card" href="<?= e((string) $rec['url']) ?>" style="padding: 15px 16px; display: flex; flex-direction: column; gap: 8px; text-decoration: none; color: inherit;">
                            <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 8px;">
                                <strong style="font-size: 1rem;">
                                    <span style="color: var(--accent);">#<?= (int) $rec['position'] ?></span>
                                    <?= e((string) $rec['name']) ?>
                                </strong>
                                <span class="dll-pill is-success" style="font-size: 0.76rem;">+<?= e(number_format((float) $rec['score_full'], 2)) ?> pts</span>
                            </div>

                            <div class="dll-muted" style="font-size: 0.82rem; display: flex; flex-wrap: wrap; align-items: center; gap: 6px;">
                                <?php if (!empty($rec['publisher'])): ?>
                                    <span><?= e((string) $rec['publisher']) ?></span> ·
                                <?php endif; ?>
                                <span class="dll-badge" style="font-size: 0.72rem;"><?= e(__('profile.rec_reason_' . (string) ($rec['reason'] ?? 'skill_match'))) ?></span>
                            </div>

                            <?php if (!empty($rec['matching_tags'])): ?>
                                <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-top: 2px;">
                                    <?php foreach ((array) $rec['matching_tags'] as $mtg): ?>
                                        <span class="dll-level-tag">
                                            <span class="dll-tag-dot" style="background: <?= e((string) $mtg['color']) ?>"></span>
                                            <?= e((string) $mtg['name']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>

<script>
    window.DLL_PROFILE_CALC = <?= $calcJson ?: '{}' ?>;
</script>
<script src="<?= e(asset('assets/js/profile-app.js')) ?>" defer></script>
