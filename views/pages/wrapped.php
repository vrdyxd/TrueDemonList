<?php
declare(strict_types=1);

$wrapped = is_array($wrapped ?? null) ? $wrapped : null;
$period = (string) ($period ?? 'year');
$year = (int) ($year ?? date('Y'));
$month = (int) ($month ?? date('n'));
$playerQuery = (string) ($playerQuery ?? '');
$playerOptions = (array) ($playerOptions ?? []);
$isDemo = !empty($isDemo);

$curYear = (int) date('Y');
$years = range($curYear, max(2020, $curYear - 5));
$months = current_locale() === 'ru'
    ? [1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь']
    : [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
?>

<section class="dll-card dll-hero" style="margin-bottom: 18px;">
    <h1 style="margin: 0 0 6px; display: flex; align-items: center; gap: 10px;">
        <?= icon('sparkles', 26) ?> <span><?= e(__('wrapped.title')) ?></span>
    </h1>
    <p class="dll-muted" style="margin: 0 0 16px; max-width: 72ch;"><?= e(__('wrapped.subtitle')) ?></p>

    <form method="get" action="<?= e(url('wrapped')) ?>" class="dll-grid dll-grid-4" style="align-items: end; gap: 12px;">
        <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
        <div class="dll-field">
            <label for="wr-player"><?= e(__('wrapped.player_label')) ?></label>
            <input id="wr-player" type="text" name="player" list="wr-player-list" class="dll-input" value="<?= e($playerQuery) ?>" placeholder="Username...">
            <datalist id="wr-player-list">
                <?php foreach ($playerOptions as $po): ?>
                    <option value="<?= e((string) ($po['username'] ?? $po['display_name'] ?? '')) ?>"><?= e((string) ($po['display_name'] ?? '')) ?></option>
                <?php endforeach; ?>
            </datalist>
        </div>

        <div class="dll-field">
            <label for="wr-period"><?= e(__('wrapped.period_label')) ?></label>
            <select id="wr-period" name="period" class="dll-select">
                <option value="month" <?= $period === 'month' ? 'selected' : '' ?>><?= e(__('wrapped.period_month')) ?></option>
                <option value="year" <?= $period === 'year' ? 'selected' : '' ?>><?= e(__('wrapped.period_year')) ?></option>
                <option value="all" <?= $period === 'all' ? 'selected' : '' ?>><?= e(__('wrapped.period_all')) ?></option>
            </select>
        </div>

        <div class="dll-field" id="wr-year-wrap" style="<?= $period === 'all' ? 'display:none;' : '' ?>">
            <label for="wr-year"><?= e(__('wrapped.year_label')) ?></label>
            <select id="wr-year" name="year" class="dll-select">
                <?php foreach ($years as $yOpt): ?>
                    <option value="<?= $yOpt ?>" <?= $year === $yOpt ? 'selected' : '' ?>><?= $yOpt ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="dll-field" id="wr-month-wrap" style="<?= $period !== 'month' ? 'display:none;' : '' ?>">
            <label for="wr-month"><?= e(__('wrapped.month_label')) ?></label>
            <select id="wr-month" name="month" class="dll-select">
                <?php foreach ($months as $mNum => $mLbl): ?>
                    <option value="<?= $mNum ?>" <?= $month === $mNum ? 'selected' : '' ?>><?= e($mLbl) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <button type="submit" class="dll-btn dll-btn-primary" style="width: 100%; justify-content: center;">
                <?= icon('sparkles', 15) ?> <span><?= e(__('wrapped.build_btn')) ?></span>
            </button>
        </div>
    </form>
</section>

<script>
(() => {
    const sel = document.getElementById('wr-period');
    const yw = document.getElementById('wr-year-wrap');
    const mw = document.getElementById('wr-month-wrap');
    if (!sel) return;
    sel.addEventListener('change', () => {
        if (yw) yw.style.display = sel.value === 'all' ? 'none' : '';
        if (mw) mw.style.display = sel.value === 'month' ? '' : 'none';
    });
})();
</script>

<?php if ($wrapped === null): ?>
    <section class="dll-card" style="text-align: center; padding: 36px 20px;">
        <p class="dll-muted" style="margin: 0;"><?= e(__('wrapped.no_player')) ?></p>
    </section>
<?php else: ?>
    <?php
    $pl = (array) $wrapped['player'];
    $tiers = (array) $wrapped['tiers'];
    $hardestObj = $wrapped['hardest_period'] ?? $pl['overall_hardest'] ?? null;
    $hardestLabel = is_array($hardestObj) ? '#' . (int) $hardestObj['position'] . ' ' . (string) $hardestObj['name'] : '—';
    $locLine = implode(' / ', array_filter([(string) ($pl['country_name'] ?? ''), (string) ($pl['subdivision_name'] ?? '')]));

    $cardPayload = [
        'site' => (string) ($wrapped['site_name'] ?? 'True DemonList'),
        'period_label' => (string) $wrapped['period_label'],
        'name' => (string) $pl['display_name'],
        'clan' => (string) ($pl['clan'] ?? ''),
        'country' => (string) ($pl['country_name'] ?? ''),
        'subdivision' => (string) ($pl['subdivision_name'] ?? ''),
        'avatar' => (string) ($pl['avatar_url'] ?? ''),
        'beaten_count' => (int) $wrapped['beaten_count'],
        'points_earned' => number_format((float) $wrapped['points_earned'], 2),
        'total_points' => number_format((float) $pl['total_points'], 2),
        'world_rank' => !empty($pl['world_rank']) ? '#' . (int) $pl['world_rank'] : '—',
        'hardest' => $hardestLabel,
        'fav_gameplay' => (string) ($wrapped['fav_gameplay'] ?? '—'),
        'fav_version' => (string) ($wrapped['fav_version'] ?? '—'),
        'tiers' => $tiers,
        'lbl_beaten' => __('wrapped.beaten_period'),
        'lbl_points' => __('wrapped.points_period'),
        'lbl_rank' => __('wrapped.world_rank'),
        'lbl_total_pts' => __('profile.points'),
        'lbl_hardest' => __('wrapped.hardest_period'),
        'lbl_fav_tag' => __('wrapped.fav_tag'),
        'lbl_fav_ver' => __('wrapped.fav_version'),
        'lbl_tiers' => __('wrapped.tier_breakdown'),
    ];
    ?>
    <script id="dll-wrapped-payload" type="application/json"><?= json_encode($cardPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

    <!-- Main Wrapped Summary Card -->
    <section class="dll-card" style="margin-bottom: 18px; border-color: var(--accent); background: linear-gradient(135deg, var(--card-bg), color-mix(in srgb, var(--accent) 10%, var(--card-bg)));">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px;">
            <div style="display: flex; align-items: center; gap: 16px;">
                <img class="dll-avatar-lg" style="width: 82px; height: 82px;" src="<?= e((string) $pl['avatar_url']) ?>" alt="<?= e((string) $pl['display_name']) ?>">
                <div>
                    <span class="dll-badge" style="margin-bottom: 6px;"><?= e((string) $wrapped['period_label']) ?></span>
                    <h2 style="margin: 0; font-size: 1.7rem;">
                        <?php if (!empty($pl['clan'])): ?><span class="dll-clan-tag">[<?= e((string) $pl['clan']) ?>]</span> <?php endif; ?>
                        <?= e((string) $pl['display_name']) ?>
                    </h2>
                    <div class="dll-muted" style="font-size: 0.9rem;">
                        @<?= e((string) $pl['username']) ?><?= $locLine !== '' ? ' · ' . e($locLine) : '' ?>
                    </div>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                <button type="button" class="dll-btn dll-btn-primary" data-wrapped-download="story">
                    <?= icon('camera', 15) ?> <span><?= e(__('wrapped.download_story')) ?></span>
                </button>
                <button type="button" class="dll-btn" data-wrapped-download="wide">
                    <?= icon('image', 15) ?> <span><?= e(__('wrapped.download_wide')) ?></span>
                </button>
                <a class="dll-btn" href="<?= e((string) $pl['profile_url']) ?>">
                    <?= icon('user', 15) ?> <span><?= e(__('wrapped.open_profile')) ?></span>
                </a>
            </div>
        </div>

        <?php if ((int) $wrapped['beaten_count'] === 0): ?>
            <div class="dll-notice" style="margin-bottom: 16px;"><?= e(__('wrapped.empty_period')) ?></div>
        <?php endif; ?>

        <div class="dll-grid dll-grid-4" style="gap: 12px; margin-bottom: 16px;">
            <div class="dll-card" style="padding: 16px;">
                <small class="dll-muted"><?= e(__('wrapped.beaten_period')) ?></small>
                <div style="font-size: 1.9rem; font-weight: 900; color: var(--accent);"><?= (int) $wrapped['beaten_count'] ?></div>
            </div>
            <div class="dll-card" style="padding: 16px;">
                <small class="dll-muted"><?= e(__('wrapped.points_period')) ?></small>
                <div style="font-size: 1.9rem; font-weight: 900;">+<?= e(number_format((float) $wrapped['points_earned'], 2)) ?></div>
            </div>
            <div class="dll-card" style="padding: 16px;">
                <small class="dll-muted"><?= e(__('wrapped.world_rank')) ?></small>
                <div style="font-size: 1.9rem; font-weight: 900;"><?= !empty($pl['world_rank']) ? '#' . (int) $pl['world_rank'] : '—' ?></div>
            </div>
            <div class="dll-card" style="padding: 16px;">
                <small class="dll-muted"><?= e(__('wrapped.hardest_period')) ?></small>
                <div style="font-size: 1.2rem; font-weight: 800; margin-top: 6px;"><?= e($hardestLabel) ?></div>
            </div>
        </div>

        <div class="dll-grid dll-grid-3" style="gap: 12px;">
            <div class="dll-card" style="padding: 14px;">
                <small class="dll-muted"><?= e(__('wrapped.fav_tag')) ?></small>
                <div style="font-size: 1.2rem; font-weight: 800; margin-top: 4px;"><?= e((string) ($wrapped['fav_gameplay'] ?? '—')) ?></div>
            </div>
            <div class="dll-card" style="padding: 14px;">
                <small class="dll-muted"><?= e(__('wrapped.fav_version')) ?></small>
                <div style="font-size: 1.2rem; font-weight: 800; margin-top: 4px;"><?= e((string) ($wrapped['fav_version'] ?? '—')) ?></div>
            </div>
            <div class="dll-card" style="padding: 14px;">
                <small class="dll-muted"><?= e(__('wrapped.best_month')) ?></small>
                <div style="font-size: 1.2rem; font-weight: 800; margin-top: 4px;"><?= e((string) ($wrapped['best_month'] ?: '—')) ?></div>
            </div>
        </div>
    </section>

    <div class="dll-grid dll-grid-2" style="gap: 18px;">
        <!-- Tier Breakdown -->
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= icon('layers', 16) ?> <?= e(__('wrapped.tier_breakdown')) ?></h3>
            <?php
            $maxTier = max(1, (int) max($tiers ?: [0]));
            $tierRows = [
                ['label' => __('list.tier_main_badge'), 'val' => (int) ($tiers['main'] ?? 0), 'color' => 'var(--accent)'],
                ['label' => __('list.tier_extended_badge'), 'val' => (int) ($tiers['extended'] ?? 0), 'color' => 'var(--accent-secondary)'],
                ['label' => __('list.tier_advanced_badge'), 'val' => (int) ($tiers['advanced'] ?? 0), 'color' => 'var(--warning)'],
                ['label' => __('list.tier_unbounded_badge'), 'val' => (int) ($tiers['unbounded'] ?? 0), 'color' => 'var(--text-muted)'],
            ];
            ?>
            <div style="display: grid; gap: 12px;">
                <?php foreach ($tierRows as $tr): ?>
                    <div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                            <strong><?= e($tr['label']) ?></strong>
                            <span><?= $tr['val'] ?></span>
                        </div>
                        <div style="height: 10px; border-radius: 999px; background: var(--input-bg); overflow: hidden;">
                            <div style="height: 100%; width: <?= $tr['val'] > 0 ? max(5, round(($tr['val'] / $maxTier) * 100)) : 0 ?>%; background: <?= $tr['color'] ?>; border-radius: 999px;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Top Beaten Demons in Period -->
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= icon('trophy', 16) ?> <?= e(__('wrapped.top_beaten')) ?></h3>
            <?php if (empty($wrapped['top_beaten'])): ?>
                <p class="dll-muted" style="margin: 0;"><?= e(__('profile.no_completions')) ?></p>
            <?php else: ?>
                <ul class="dll-kv-list">
                    <?php foreach ((array) $wrapped['top_beaten'] as $lv): ?>
                        <li class="dll-kv-item">
                            <a href="<?= e((string) $lv['url']) ?>" style="font-weight: 700;">
                                <span style="color: var(--accent);">#<?= (int) $lv['position'] ?></span> <?= e((string) $lv['name']) ?>
                            </a>
                            <span class="dll-pill"><?= e(number_format((float) $lv['score'], 2)) ?> pts</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <script src="<?= e(asset('assets/js/wrapped-card.js')) ?>" defer></script>
<?php endif; ?>
