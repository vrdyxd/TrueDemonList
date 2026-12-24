<?php
declare(strict_types=1);
$isDemo = !empty($isDemo);
$lb = (array) ($leaderboard ?? []);
$allTags = (array) ($allTags ?? []);
$customLists = (array) ($customLists ?? []);
?>

<style>
.dll-multi-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    max-height: 112px;
    overflow-y: auto;
    padding: 8px;
    border-radius: var(--radius-sm);
    background: var(--input-bg);
    border: 1px solid var(--card-border);
}
.dll-multi-tag-btn {
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid var(--card-border);
    background: var(--card-bg);
    color: var(--text-muted);
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 140ms ease, color 140ms ease, border-color 140ms ease;
}
.dll-multi-tag-btn.is-active {
    background: var(--accent);
    color: var(--accent-contrast);
    border-color: var(--accent);
}
.dll-wheel-stage {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 12px 26px 12px 12px;
    max-width: 100%;
}
.dll-wheel-pointer {
    position: absolute;
    right: 2px;
    top: 50%;
    transform: translateY(-50%);
    width: 38px;
    height: 38px;
    pointer-events: none;
    filter: drop-shadow(0 4px 10px rgba(0,0,0,0.65));
}
.dll-wheel-winner-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.76);
    backdrop-filter: blur(6px);
    z-index: 1200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.dll-wheel-winner-backdrop.is-open { display: flex; }
.dll-wheel-winner-card {
    position: relative;
    width: min(460px, 100%);
    border-radius: 18px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.18);
    background: var(--card-bg);
    box-shadow: 0 28px 80px rgba(0,0,0,0.72);
    padding: 28px 26px 24px;
    isolation: isolate;
}
.dll-wheel-winner-bg {
    position: absolute;
    inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0.42;
    z-index: -2;
}
.dll-wheel-winner-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(110deg, rgba(6,10,20,0.92) 0%, rgba(6,10,20,0.58) 55%, rgba(6,10,20,0.85) 100%);
    z-index: -1;
}
#dll-confetti-canvas {
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    pointer-events: none;
    z-index: 1250;
}
</style>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('roulette?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<section class="dll-card dll-hero">
    <h1><?= icon('dice', 24) ?> <?= e(__('roulette.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('roulette.subtitle')) ?></p>
</section>

<div id="dll-roulette-root" data-demo="<?= $isDemo ? '1' : '0' ?>">
    <!-- Mode Switcher: Classic Roulette vs Wheel Spinner -->
    <div class="dll-tabs" style="margin-bottom: 18px;">
        <button type="button" class="dll-tab-btn is-active" data-roulette-tab="classic">
            <?= icon('dice', 15) ?> <?= e(__('roulette.tab_classic')) ?>
        </button>
        <button type="button" class="dll-tab-btn" data-roulette-tab="wheel">
            <?= icon('target', 15) ?> <?= e(__('roulette.tab_wheel')) ?>
        </button>
    </div>

    <!-- ═══ TAB 1: CLASSIC ROULETTE (All 4 Tiers + Custom Lists + Multi-Tags) ═══ -->
    <div id="dll-roulette-classic-panel" class="dll-detail-columns">
        <section class="dll-card">
            <div class="dll-grid dll-grid-2" style="margin-bottom: 12px;">
                <div class="dll-field">
                    <label for="dll-roulette-tier"><?= e(__('filters.tier_label')) ?></label>
                    <select id="dll-roulette-tier" class="dll-select">
                        <option value="all"><?= e(__('filters.tier_all')) ?></option>
                        <option value="main"><?= e(__('filters.tier_main')) ?></option>
                        <option value="extended"><?= e(__('filters.tier_extended')) ?></option>
                        <option value="advanced"><?= e(__('filters.tier_advanced')) ?></option>
                        <option value="unbounded"><?= e(__('filters.tier_unbounded')) ?></option>
                        <?php foreach ($customLists as $cl): ?>
                            <option value="custom:<?= e((string) $cl['slug']) ?>">Custom: <?= e((string) $cl['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="dll-field">
                    <label for="dll-roulette-max-skips"><?= e(__('roulette.max_skips')) ?></label>
                    <select id="dll-roulette-max-skips" class="dll-select">
                        <option value="-1"><?= e(__('roulette.skips_unlimited')) ?></option>
                        <option value="0">0 (<?= e(__('roulette.skips_none')) ?>)</option>
                        <option value="1">1</option>
                        <option value="3" selected>3</option>
                        <option value="5">5</option>
                        <option value="10">10</option>
                    </select>
                </div>
            </div>

            <?php if ($allTags !== []): ?>
                <div class="dll-field" style="margin-bottom: 12px;">
                    <label><?= e(__('filters.tags')) ?> <span class="dll-muted" style="font-weight: 500;">(<?= e(__('roulette.multi_tag_hint')) ?>)</span></label>
                    <div class="dll-multi-tags" id="dll-classic-tags">
                        <?php foreach ($allTags as $tg): ?>
                            <button type="button" class="dll-multi-tag-btn" data-classic-tag="<?= e((string) $tg['slug']) ?>">
                                <?= e((string) $tg['name']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="dll-grid dll-grid-3" style="margin-bottom: 14px;">
                <div class="dll-field">
                    <label for="dll-roulette-rank-min"><?= e(__('roulette.rank_from')) ?></label>
                    <input id="dll-roulette-rank-min" type="number" min="1" class="dll-input" placeholder="#1">
                </div>
                <div class="dll-field">
                    <label for="dll-roulette-rank-max"><?= e(__('roulette.rank_to')) ?></label>
                    <input id="dll-roulette-rank-max" type="number" min="1" class="dll-input" placeholder="#300">
                </div>
                <div class="dll-field">
                    <label for="dll-roulette-skip-step"><?= e(__('roulette.skip_penalty')) ?></label>
                    <select id="dll-roulette-skip-step" class="dll-select">
                        <option value="1">+1%</option>
                        <option value="2" selected>+2%</option>
                        <option value="5">+5%</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px;">
                <input id="dll-roulette-seed" type="text" class="dll-input" style="width: 170px;" placeholder="<?= e(__('roulette.seed_placeholder')) ?>">
                <button type="button" id="dll-roulette-start" class="dll-btn dll-btn-primary"><?= icon('play', 14) ?> <?= e(__('roulette.start')) ?></button>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;">
                <input id="dll-roulette-savecode" type="text" class="dll-input" style="flex: 1; min-width: 200px;" placeholder="<?= e(__('roulette.savecode_placeholder')) ?>">
                <button type="button" id="dll-roulette-loadcode" class="dll-btn dll-btn-sm"><?= e(__('roulette.load_code')) ?></button>
                <button type="button" id="dll-roulette-exportcode" class="dll-btn dll-btn-sm"><?= icon('copy', 13) ?> <?= e(__('roulette.export_code')) ?></button>
            </div>

            <div id="dll-roulette-stage" style="display: none;">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 14px;">
                    <span class="dll-pill" id="dll-roulette-score"><?= e(__('roulette.round_score')) ?>: 0</span>
                    <span class="dll-pill" id="dll-roulette-skips"><?= e(__('roulette.skips_label')) ?>: 0</span>
                    <span class="dll-pill" id="dll-roulette-pool-count"></span>
                    <span class="dll-pill is-success" id="dll-roulette-target"><?= e(__('roulette.current_target')) ?>: 1%</span>
                </div>

                <div class="dll-card" style="margin-bottom: 16px;">
                    <h2 id="dll-roulette-name" style="margin: 0 0 6px;"></h2>
                    <p id="dll-roulette-meta" class="dll-muted" style="margin: 0;"></p>
                </div>

                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <input id="dll-roulette-pct" type="number" min="1" max="100" value="1" class="dll-input" style="width: 110px;">
                    <button type="button" id="dll-roulette-next" class="dll-btn dll-btn-primary"><?= e(__('roulette.next_level')) ?></button>
                    <button type="button" id="dll-roulette-skip" class="dll-btn"><?= e(__('roulette.skip')) ?> (+2%)</button>
                    <button type="button" id="dll-roulette-stop" class="dll-btn"><?= e(__('roulette.give_up')) ?></button>
                </div>
            </div>

            <p id="dll-roulette-msg" class="dll-muted" style="margin-top: 14px;"></p>
        </section>

        <section class="dll-card" style="align-self: start;">
            <h2 style="margin-top: 0;"><?= icon('trophy', 18) ?> <?= e(__('roulette.leaderboard_title')) ?></h2>
            <?php if ($lb === []): ?>
                <p class="dll-muted"><?= e(__('roulette.leaderboard_empty')) ?></p>
            <?php else: ?>
                <ul class="dll-kv-list" style="margin: 0;">
                    <?php foreach ($lb as $idx => $r): ?>
                        <li class="dll-kv-item">
                            <span><strong>#<?= $idx + 1 ?></strong> <?= e((string) $r['player_name']) ?> <small class="dll-muted">(<?= e((string) $r['source_mode']) ?>)</small></span>
                            <span class="dll-pill"><?= (int) $r['score_reached'] ?>% · <?= (int) $r['levels_cleared'] ?> lvls</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- ═══ TAB 2: WHEEL SPINNER (Photos 2 & 3 Design: Thumbnails in Slices + Winner Modal Close/Remove) ═══ -->
    <div id="dll-roulette-wheel-panel" class="dll-detail-columns" style="display: none;">
        <section class="dll-card" style="display: flex; flex-direction: column; align-items: center; gap: 16px;">
            <div style="width: 100%; display: flex; justify-content: space-between; align-items: center; gap: 10px;">
                <strong style="font-size: 1.05rem; letter-spacing: 0.04em; text-transform: uppercase;"><?= e(__('roulette.tab_wheel')) ?></strong>
                <span class="dll-pill" id="dll-wheel-count">0</span>
            </div>

            <div class="dll-wheel-stage">
                <canvas id="dll-wheel-canvas" width="460" height="460" style="max-width: 100%; height: auto; display: block; border-radius: 50%; box-shadow: 0 18px 54px rgba(0,0,0,0.55);"></canvas>
                <svg class="dll-wheel-pointer" viewBox="0 0 36 36" aria-hidden="true">
                    <path d="M4 18 L32 5 Q35 4 34 8 L29 18 L34 28 Q35 32 32 31 Z" fill="var(--accent)" stroke="var(--bg)" stroke-width="2"/>
                </svg>
            </div>

            <div style="display: flex; gap: 10px; flex-wrap: wrap; justify-content: center;">
                <button type="button" id="dll-wheel-spin" class="dll-btn dll-btn-primary" style="padding: 11px 28px; font-weight: 800; font-size: 0.98rem;">
                    <?= icon('play', 16) ?> <span><?= e(__('roulette.wheel_spin_btn')) ?></span>
                </button>
                <button type="button" id="dll-wheel-reset" class="dll-btn">
                    <?= icon('refresh', 14) ?> <span><?= e(__('roulette.wheel_reset_btn')) ?></span>
                </button>
            </div>

            <div id="dll-wheel-removed-list" style="width: 100%;"></div>
        </section>

        <section class="dll-card" style="align-self: start;">
            <h2 style="margin-top: 0; font-size: 1.05rem;"><?= icon('filter', 16) ?> <?= e(__('roulette.wheel_pool_title')) ?></h2>

            <div class="dll-field" style="margin-bottom: 10px;">
                <label for="dll-wheel-tier"><?= e(__('filters.tier_label')) ?></label>
                <select id="dll-wheel-tier" class="dll-select">
                    <option value="all"><?= e(__('filters.tier_all')) ?></option>
                    <option value="main"><?= e(__('filters.tier_main')) ?></option>
                    <option value="extended"><?= e(__('filters.tier_extended')) ?></option>
                    <option value="advanced"><?= e(__('filters.tier_advanced')) ?></option>
                    <option value="unbounded"><?= e(__('filters.tier_unbounded')) ?></option>
                    <?php foreach ($customLists as $cl): ?>
                        <option value="custom:<?= e((string) $cl['slug']) ?>">Custom: <?= e((string) $cl['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($allTags !== []): ?>
                <div class="dll-field" style="margin-bottom: 10px;">
                    <label><?= e(__('filters.tags')) ?></label>
                    <div class="dll-multi-tags" id="dll-wheel-tags">
                        <?php foreach ($allTags as $tg): ?>
                            <button type="button" class="dll-multi-tag-btn" data-wheel-tag="<?= e((string) $tg['slug']) ?>">
                                <?= e((string) $tg['name']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="dll-grid dll-grid-2" style="margin-bottom: 10px;">
                <div class="dll-field">
                    <label for="dll-wheel-rank-min"><?= e(__('roulette.rank_from')) ?></label>
                    <input id="dll-wheel-rank-min" type="number" min="1" class="dll-input" placeholder="#1">
                </div>
                <div class="dll-field">
                    <label for="dll-wheel-rank-max"><?= e(__('roulette.rank_to')) ?></label>
                    <input id="dll-wheel-rank-max" type="number" min="1" class="dll-input" placeholder="#300">
                </div>
            </div>

            <button type="button" id="dll-wheel-load" class="dll-btn dll-btn-primary dll-btn-sm" style="width: 100%; justify-content: center; margin-bottom: 12px;">
                <?= icon('download', 14) ?> <span><?= e(__('roulette.wheel_load_pool')) ?></span>
            </button>

            <div style="display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 8px;">
                <button type="button" id="dll-wheel-select-all" class="dll-btn dll-btn-sm"><?= e(__('roulette.wheel_select_all')) ?></button>
                <button type="button" id="dll-wheel-random-8" class="dll-btn dll-btn-sm"><?= e(__('roulette.wheel_random_8')) ?></button>
                <button type="button" id="dll-wheel-clear-all" class="dll-btn dll-btn-sm"><?= e(__('roulette.wheel_clear_all')) ?></button>
            </div>

            <input id="dll-wheel-search" type="search" class="dll-input" style="margin-bottom: 8px;" placeholder="<?= e(__('roulette.wheel_search_ph')) ?>">

            <div id="dll-wheel-checklist" style="max-height: 300px; overflow-y: auto; border: 1px solid var(--card-border); border-radius: 10px; padding: 6px; background: var(--input-bg);"></div>
        </section>
    </div>
</div>

<!-- Confetti + Photo 2 Winner Modal (Close or Remove directly on winner) -->
<canvas id="dll-confetti-canvas" style="display: none;"></canvas>
<div class="dll-wheel-winner-backdrop" id="dll-wheel-winner-modal" role="dialog" aria-modal="true">
    <div class="dll-wheel-winner-card">
        <div class="dll-wheel-winner-bg" id="dll-winner-bg"></div>
        <div class="dll-wheel-winner-scrim"></div>
        <button type="button" class="dll-btn dll-btn-sm" id="dll-winner-x" style="position: absolute; top: 14px; right: 14px;" aria-label="<?= e(__('common.close')) ?>">
            <?= icon('x', 14) ?>
        </button>
        <div style="font-size: 0.92rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
            <?= icon('trophy', 16) ?> <span><?= e(__('roulette.wheel_winner')) ?></span>
        </div>
        <h2 id="dll-winner-title" style="margin: 0 0 18px; font-size: 1.85rem; line-height: 1.15; font-weight: 900; color: #fff;"></h2>
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
            <button type="button" class="dll-btn" id="dll-winner-close"><?= e(__('common.close')) ?></button>
            <button type="button" class="dll-btn dll-btn-primary" id="dll-winner-remove"><?= icon('trash', 14) ?> <span><?= e(__('roulette.wheel_remove_winner')) ?></span></button>
            <a class="dll-btn dll-btn-sm" id="dll-winner-open" href="#" style="margin-left: auto;"><?= icon('external', 14) ?></a>
        </div>
    </div>
</div>

<script src="<?= e(asset('assets/js/roulette-wheel.js')) ?>" defer></script>
