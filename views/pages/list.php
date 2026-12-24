<?php
declare(strict_types=1);

use App\Core\View;

$items = $initialData['items'] ?? [];
$total = (int) ($initialData['total'] ?? 0);
$page = (int) ($initialData['page'] ?? 1);
$hasMore = !empty($initialData['has_more']);
$dbConnected = !empty($initialData['db_connected']);
$isDemo = !empty($isDemo);
$tier = (string) ($filters['tier'] ?? 'all');
$sort = (string) ($filters['sort'] ?? 'rank_asc');
$compFilter = (string) ($filters['completion_filter'] ?? 'all');
?>

<?php if (!empty($sharedTheme)): ?>
    <div class="dll-shared-banner">
        <strong><?= e(__('theme.shared_banner', ['name' => (string) $sharedTheme['name']])) ?></strong>
        <div style="display: flex; gap: 8px;">
            <button type="button" id="dll-save-shared-theme-btn" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= e(__('theme.apply_shared')) ?>
            </button>
            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('list')) ?>"><?= e(__('common.reset')) ?></a>
        </div>
    </div>
<?php endif; ?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section
    id="dll-list-app"
    data-demo="<?= $isDemo ? '1' : '0' ?>"
    data-page="<?= $page ?>"
    data-total="<?= $total ?>"
    data-has-more="<?= $hasMore ? '1' : '0' ?>"
    data-initial-tags="<?= e((string) ($filters['tags'] ?? '')) ?>"
>
    <!-- Sticky Search & Filters Toolbar -->
    <div class="dll-toolbar-wrap">
        <div class="dll-toolbar">
            <div class="dll-search-box">
                <span class="dll-search-icon" aria-hidden="true"><?= icon('search', 16) ?></span>
                <input
                    id="dll-search-input"
                    type="search"
                    class="dll-input"
                    value="<?= e((string) ($filters['q'] ?? '')) ?>"
                    placeholder="<?= e(__('filters.search_placeholder')) ?>"
                    aria-label="<?= e(__('filters.search_placeholder')) ?>"
                >
            </div>

            <div class="dll-go-rank">
                <input
                    id="dll-go-rank-input"
                    type="number"
                    min="1"
                    class="dll-input"
                    placeholder="<?= e(__('filters.go_rank')) ?>"
                    aria-label="<?= e(__('filters.go_rank')) ?>"
                >
                <button type="button" id="dll-go-rank-btn" class="dll-btn dll-btn-sm" title="<?= e(__('filters.go_btn')) ?>"><?= icon('arrow-right', 14) ?></button>
            </div>

            <select id="dll-view-select" class="dll-select dll-toolbar-select" aria-label="<?= e(__('filters.view_mode')) ?>">
                <option value="list"><?= e(__('filters.view_list')) ?></option>
                <option value="grid"><?= e(__('filters.view_grid')) ?></option>
                <option value="compact"><?= e(__('filters.view_compact')) ?></option>
            </select>

            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('pending')) ?>" title="<?= e(__('pending.title')) ?>">
                <?= icon('clock', 14) ?>
                <span><?= e(__('nav.pending_list')) ?></span>
            </a>

            <button
                type="button"
                id="dll-filter-toggle-btn"
                class="dll-btn dll-filter-toggle"
                aria-expanded="false"
                aria-controls="dll-filters-panel"
            >
                <?= icon('filter', 15) ?>
                <span><?= e(__('filters.filters')) ?></span>
                <span id="dll-filter-badge" class="dll-filter-badge" style="display: none;">0</span>
            </button>
        </div>

        <!-- Expandable Advanced Filters Panel -->
        <div id="dll-filters-panel" class="dll-filters-panel">
            <div class="dll-filters-grid">
                <div class="dll-filter-field">
                    <label for="dll-tier-select"><?= e(__('filters.tier_label')) ?></label>
                    <select id="dll-tier-select" class="dll-select">
                        <option value="all" <?= $tier === 'all' ? 'selected' : '' ?>><?= e(__('filters.tier_all')) ?></option>
                        <option value="main" <?= $tier === 'main' ? 'selected' : '' ?>><?= e(__('filters.tier_main')) ?></option>
                        <option value="extended" <?= $tier === 'extended' ? 'selected' : '' ?>><?= e(__('filters.tier_extended')) ?></option>
                        <option value="advanced" <?= $tier === 'advanced' ? 'selected' : '' ?>><?= e(__('filters.tier_advanced')) ?></option>
                        <option value="unbounded" <?= $tier === 'unbounded' ? 'selected' : '' ?>><?= e(__('filters.tier_unbounded')) ?></option>
                    </select>
                </div>

                <div class="dll-filter-field">
                    <label for="dll-filter-completion"><?= e(__('filters.completion_label')) ?></label>
                    <select id="dll-filter-completion" class="dll-select">
                        <option value="all" <?= $compFilter === 'all' ? 'selected' : '' ?>><?= e(__('filters.comp_all')) ?></option>
                        <option value="user_completed" <?= $compFilter === 'user_completed' ? 'selected' : '' ?>><?= e(__('filters.comp_user_done')) ?></option>
                        <option value="user_not_completed" <?= $compFilter === 'user_not_completed' ? 'selected' : '' ?>><?= e(__('filters.comp_user_not')) ?></option>
                        <option value="clan_completed" <?= $compFilter === 'clan_completed' ? 'selected' : '' ?>><?= e(__('filters.comp_clan_done')) ?></option>
                        <option value="clan_not_completed" <?= $compFilter === 'clan_not_completed' ? 'selected' : '' ?>><?= e(__('filters.comp_clan_not')) ?></option>
                    </select>
                </div>

                <div class="dll-filter-field">
                    <label for="dll-filter-user-target"><?= e(__('filters.target_user_clan')) ?></label>
                    <div class="dll-range-pair">
                        <input id="dll-filter-user-target" type="text" class="dll-input" value="<?= e((string) ($filters['filter_user'] ?? '')) ?>" placeholder="<?= e(__('filters.user_placeholder')) ?>">
                        <input id="dll-filter-clan-target" type="text" class="dll-input" value="<?= e((string) ($filters['filter_clan'] ?? '')) ?>" placeholder="<?= e(__('filters.clan_placeholder')) ?>">
                    </div>
                </div>

                <div class="dll-filter-field">
                    <label for="dll-filter-creator"><?= e(__('filters.creator')) ?></label>
                    <input id="dll-filter-creator" type="text" class="dll-input" value="<?= e((string) ($filters['creator'] ?? '')) ?>" placeholder="<?= e(__('filters.creator_placeholder')) ?>">
                </div>

                <div class="dll-filter-field">
                    <label for="dll-filter-verifier"><?= e(__('filters.verifier')) ?></label>
                    <input id="dll-filter-verifier" type="text" class="dll-input" value="<?= e((string) ($filters['verifier'] ?? '')) ?>" placeholder="<?= e(__('filters.verifier_placeholder')) ?>">
                </div>

                <div class="dll-filter-field">
                    <label><?= e(__('filters.victors')) ?></label>
                    <div class="dll-range-pair">
                        <input id="dll-filter-victors-min" type="number" min="0" class="dll-input" value="<?= e((string) ($filters['victors_min'] ?? '')) ?>" placeholder="<?= e(__('filters.victors_min')) ?>">
                        <input id="dll-filter-victors-max" type="number" min="0" class="dll-input" value="<?= e((string) ($filters['victors_max'] ?? '')) ?>" placeholder="<?= e(__('filters.victors_max')) ?>">
                    </div>
                </div>

                <div class="dll-filter-field">
                    <label><?= e(__('filters.rank_range')) ?></label>
                    <div class="dll-range-pair">
                        <input id="dll-filter-rank-min" type="number" min="1" class="dll-input" value="<?= e((string) ($filters['rank_min'] ?? '')) ?>" placeholder="<?= e(__('filters.rank_from')) ?>">
                        <input id="dll-filter-rank-max" type="number" min="1" class="dll-input" value="<?= e((string) ($filters['rank_max'] ?? '')) ?>" placeholder="<?= e(__('filters.rank_to')) ?>">
                    </div>
                </div>
            </div>

            <?php if (!empty($tagsByCategory)): ?>
                <div class="dll-tags-filter-wrap">
                    <?php foreach ($tagsByCategory as $cat => $tagList): ?>
                        <div class="dll-tag-group">
                            <span class="dll-tag-group-title"><?= e(__('list.tag_cat_' . $cat)) ?></span>
                            <?php foreach ($tagList as $tag): ?>
                                <button type="button" class="dll-tag-chip" data-tag-filter="<?= e((string) $tag['slug']) ?>">
                                    <span class="dll-tag-dot" style="background: <?= e((string) $tag['color']) ?>"></span>
                                    <span><?= e((string) $tag['name']) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="dll-filters-footer">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px;">
                    <label class="dll-checkbox-pill">
                        <input id="dll-filter-favorites" type="checkbox" <?= !empty($filters['favorites']) ? 'checked' : '' ?>>
                        <span><?= icon('heart', 14) ?> <?= e(__('filters.favorites')) ?></span>
                    </label>

                    <select id="dll-sort-select" class="dll-select dll-toolbar-select" aria-label="<?= e(__('filters.sort_label')) ?>">
                        <option value="rank_asc" <?= $sort === 'rank_asc' ? 'selected' : '' ?>><?= e(__('filters.sort_rank_asc')) ?></option>
                        <option value="rank_desc" <?= $sort === 'rank_desc' ? 'selected' : '' ?>><?= e(__('filters.sort_rank_desc')) ?></option>
                        <option value="enjoyment_desc" <?= $sort === 'enjoyment_desc' ? 'selected' : '' ?>><?= e(__('filters.sort_enjoyment_desc')) ?></option>
                        <option value="victors_desc" <?= $sort === 'victors_desc' ? 'selected' : '' ?>><?= e(__('filters.sort_victors_desc')) ?></option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>><?= e(__('filters.sort_name_asc')) ?></option>
                    </select>
                </div>

                <div style="display: flex; gap: 8px;">
                    <button type="button" id="dll-clear-filters-btn" class="dll-btn dll-btn-sm"><?= e(__('filters.clear_all')) ?></button>
                    <button type="button" id="dll-apply-filters-btn" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('filters.apply_filters')) ?></button>
                </div>
            </div>
        </div>
    </div>

    <div class="dll-list-meta">
        <span id="dll-showing-count"><?= e(__('list.showing_count', ['shown' => count($items), 'total' => $total])) ?></span>
    </div>

    <!-- Level Cards Grid/List Container -->
    <div id="dll-levels-container" class="dll-levels-container" data-view="list">
        <?php if ($items === []): ?>
            <div class="dll-card dll-empty-state">
                <h2 style="margin: 0 0 8px;"><?= e(__('list.empty_title')) ?></h2>
                <p class="dll-muted" style="margin: 0 0 18px;">
                    <?= e($dbConnected ? __('list.empty_filtered') : __('list.empty_db')) ?>
                </p>
                <?php if (!$isDemo): ?>
                    <a class="dll-btn dll-btn-primary" href="<?= e(url('?demo=1')) ?>">
                        <?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($items as $level): ?>
                <?php
                $rank = (int) $level['position'];
                $topClass = $rank === 1 ? 'is-top1' : ($rank === 2 ? 'is-top2' : ($rank === 3 ? 'is-top3' : ''));
                $hasAnim = !empty($level['banner']['is_animated']);
                $creatorsList = (array) ($level['creators'] ?? []);
                $creatorsLabel = $creatorsList !== []
                    ? implode(', ', array_slice($creatorsList, 0, 3)) . (count($creatorsList) > 3 ? ' +' : '')
                    : (string) ($level['publisher'] ?? '');
                $isFav = !empty($level['is_favorite']);
                ?>
                <article
                    class="dll-level-card <?= $hasAnim ? 'has-animated-banner' : '' ?>"
                    data-banner-card
                    data-level-id="<?= (int) $level['id'] ?>"
                    data-rank="<?= $rank ?>"
                >
                    <a class="dll-level-thumb" href="<?= e((string) $level['url']) ?>" aria-label="<?= e((string) $level['name']) ?>">
                        <span class="dll-rank-pill <?= $topClass ?>">#<?= $rank ?></span>
                        <?php if (!empty($level['thumbnail_url'])): ?>
                            <img src="<?= e((string) $level['thumbnail_url']) ?>" alt="<?= e((string) $level['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <div style="width:100%;height:100%;display:grid;place-items:center;color:var(--text-muted);font-weight:800;">#<?= $rank ?></div>
                        <?php endif; ?>
                        <span class="dll-level-thumb-play" aria-hidden="true"><?= icon('play', 18) ?></span>
                    </a>

                    <div class="dll-level-body">
                        <?= View::renderPartial('partials/level_banner', ['banner' => $level['banner'] ?? [], 'showBadge' => true]) ?>

                        <div class="dll-level-main">
                            <div class="dll-level-heading">
                                <span class="dll-inline-rank">#<?= $rank ?></span>
                                <h2 class="dll-level-title">
                                    <a href="<?= e((string) $level['url']) ?>"><?= e((string) $level['name']) ?></a>
                                </h2>
                                <?php if (!empty($level['level_id'])): ?>
                                    <button type="button" class="dll-copy-btn" data-copy-text="<?= e((string) $level['level_id']) ?>" data-copy-msg="<?= e(__('common.copied')) ?>" title="<?= e(__('level.copy_id')) ?>">
                                        <?= icon('copy', 12) ?> <span><?= e((string) $level['level_id']) ?></span>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="dll-level-sub">
                                <?php if ($creatorsLabel !== ''): ?>
                                    <span><?= e(__('list.by_creator', ['creator' => $creatorsLabel])) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($level['verifier'])): ?>
                                    <span><?= e(__('list.verified_by', ['verifier' => (string) $level['verifier']])) ?></span>
                                <?php endif; ?>
                                <span><?= e(__('list.victors_short', ['count' => (int) ($level['victor_count'] ?? 0)])) ?></span>
                                <?php if (isset($level['enjoyment_avg']) && $level['enjoyment_avg'] !== null): ?>
                                    <span class="dll-enjoy-pill" title="<?= e(__('level.rate_fun')) ?>">
                                        <?= icon('smile', 12) ?> <?= e(number_format((float) $level['enjoyment_avg'], 1)) ?>/10
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($level['tags'])): ?>
                                <div class="dll-level-tags">
                                    <?php foreach (array_slice((array) $level['tags'], 0, 5) as $tag): ?>
                                        <span class="dll-level-tag">
                                            <span class="dll-tag-dot" style="background: <?= e((string) $tag['color']) ?>"></span>
                                            <?= e((string) $tag['name']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="dll-level-aside">
                            <div>
                                <div class="dll-score-main">
                                    <?= e(__('list.pts_short', ['pts' => number_format((float) $level['score_full'], 2)])) ?>
                                </div>
                                <div class="dll-score-sub">
                                    <?php if ($level['score_list_percent'] !== null): ?>
                                        <?= e(__('list.list_pct_short', [
                                            'pct' => (int) $level['requirement'],
                                            'pts' => number_format((float) $level['score_list_percent'], 2),
                                        ])) ?>
                                    <?php else: ?>
                                        <?= e(__('list.only_100')) ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="dll-fav-btn <?= $isFav ? 'is-active' : '' ?>"
                                data-fav-toggle="<?= (int) $level['id'] ?>"
                                aria-label="<?= e($isFav ? __('list.favorite_remove') : __('list.favorite_add')) ?>"
                                title="<?= e($isFav ? __('list.favorite_remove') : __('list.favorite_add')) ?>"
                            ><?= icon($isFav ? 'heart-filled' : 'heart', 16) ?></button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div id="dll-load-more-wrap" class="dll-load-more-wrap" style="display: <?= $hasMore ? 'block' : 'none' ?>;">
        <button type="button" id="dll-load-more-btn" class="dll-btn dll-btn-primary">
            <?= e(__('list.load_more')) ?>
        </button>
    </div>
</section>

<script src="<?= e(asset('assets/js/list-app.js')) ?>" defer></script>
