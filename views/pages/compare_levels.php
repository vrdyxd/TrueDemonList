<?php
declare(strict_types=1);
$cmp = (array) ($compare ?? []);
$ready = !empty($cmp['ready']);
$levels = (array) ($allLevels ?? []);
$r1 = (int) ($rank1 ?? 0);
$r2 = (int) ($rank2 ?? 0);
$isDemo = !empty($isDemo);
?>

<section class="dll-card dll-hero">
    <h1 style="margin: 0 0 6px;"><?= icon('layers', 24) ?> <?= e(__('compare_levels.title')) ?></h1>
    <p class="dll-muted" style="margin: 0 0 16px;"><?= e(__('compare_levels.subtitle')) ?></p>

    <form method="get" action="<?= e(url('compare-levels')) ?>" class="dll-grid dll-grid-3" style="align-items: end;">
        <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
        <div class="dll-field">
            <label for="cl-l1"><?= e(__('compare_levels.level1')) ?></label>
            <select id="cl-l1" name="l1" class="dll-select">
                <option value=""><?= e(__('compare_levels.pick_level')) ?></option>
                <?php foreach ($levels as $lv): ?>
                    <option value="<?= (int) $lv['position'] ?>" <?= $r1 === (int) $lv['position'] ? 'selected' : '' ?>>
                        #<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="dll-field">
            <label for="cl-l2"><?= e(__('compare_levels.level2')) ?></label>
            <select id="cl-l2" name="l2" class="dll-select">
                <option value=""><?= e(__('compare_levels.pick_level')) ?></option>
                <?php foreach ($levels as $lv): ?>
                    <option value="<?= (int) $lv['position'] ?>" <?= $r2 === (int) $lv['position'] ? 'selected' : '' ?>>
                        #<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="dll-btn dll-btn-primary"><?= icon('compare', 15) ?> <?= e(__('compare.btn')) ?></button>
    </form>
</section>

<?php if ($ready): ?>
    <?php
    $a = (array) $cmp['l1'];
    $b = (array) $cmp['l2'];
    $both = (array) ($cmp['both_victors'] ?? []);
    ?>
    <div class="dll-grid dll-grid-2" style="margin-bottom: 18px;">
        <?php foreach ([$a, $b] as $lv): ?>
            <section class="dll-card" style="display: flex; align-items: center; gap: 14px;">
                <?php if (!empty($lv['thumbnail_url'])): ?>
                    <img src="<?= e((string) $lv['thumbnail_url']) ?>" alt="" style="width: 96px; height: 58px; object-fit: cover; border-radius: 10px; flex-shrink: 0;">
                <?php endif; ?>
                <div style="min-width: 0;">
                    <a href="<?= e((string) $lv['url']) ?>" style="font-size: 1.15rem; font-weight: 800; color: var(--text);">
                        #<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?>
                    </a>
                    <div class="dll-muted" style="font-size: 0.85rem;">
                        <?= e((string) ($lv['publisher'] ?? '')) ?> · <?= e(__('level.verifier')) ?>: <?= e((string) ($lv['verifier'] ?? '—')) ?>
                    </div>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <section class="dll-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 12px;"><?= icon('chart', 18) ?> <?= e(__('compare.stats_breakdown')) ?></h2>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr>
                        <th>#<?= (int) $a['position'] ?> <?= e((string) $a['name']) ?></th>
                        <th style="text-align: center;"><?= e(__('compare.metric')) ?></th>
                        <th style="text-align: right;">#<?= (int) $b['position'] ?> <?= e((string) $b['name']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="<?= (int) $a['position'] < (int) $b['position'] ? 'color: var(--accent); font-weight: 800;' : '' ?>">#<?= (int) $a['position'] ?></td>
                        <td style="text-align: center;" class="dll-muted">Rank</td>
                        <td style="text-align: right; <?= (int) $b['position'] < (int) $a['position'] ? 'color: var(--accent); font-weight: 800;' : '' ?>">#<?= (int) $b['position'] ?></td>
                    </tr>
                    <tr>
                        <td><strong><?= e(number_format((float) $a['score_full'], 2)) ?> pts</strong></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.total_score')) ?></td>
                        <td style="text-align: right;"><strong><?= e(number_format((float) $b['score_full'], 2)) ?> pts</strong></td>
                    </tr>
                    <tr>
                        <td><?= $a['score_list_percent'] !== null ? (int) $a['requirement'] . '% (' . e(number_format((float) $a['score_list_percent'], 2)) . ' pts)' : '100%' ?></td>
                        <td style="text-align: center;" class="dll-muted">List %</td>
                        <td style="text-align: right;"><?= $b['score_list_percent'] !== null ? (int) $b['requirement'] . '% (' . e(number_format((float) $b['score_list_percent'], 2)) . ' pts)' : '100%' ?></td>
                    </tr>
                    <tr>
                        <td><?= (int) ($a['victor_count'] ?? 0) ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.victors_count')) ?></td>
                        <td style="text-align: right;"><?= (int) ($b['victor_count'] ?? 0) ?></td>
                    </tr>
                    <tr>
                        <td><?= e(format_length_mmss((string) ($a['level_length'] ?? '')) ?: '—') ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.length')) ?></td>
                        <td style="text-align: right;"><?= e(format_length_mmss((string) ($b['level_length'] ?? '')) ?: '—') ?></td>
                    </tr>
                    <tr>
                        <td><?= isset($a['ratings']['fun']) && $a['ratings']['fun'] !== null ? e(number_format((float) $a['ratings']['fun'], 1)) . '/10' : '—' ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.rate_fun')) ?></td>
                        <td style="text-align: right;"><?= isset($b['ratings']['fun']) && $b['ratings']['fun'] !== null ? e(number_format((float) $b['ratings']['fun'], 1)) . '/10' : '—' ?></td>
                    </tr>
                    <tr>
                        <td><?= isset($a['ratings']['gameplay']) && $a['ratings']['gameplay'] !== null ? e(number_format((float) $a['ratings']['gameplay'], 1)) . '/10' : '—' ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.rate_gameplay')) ?></td>
                        <td style="text-align: right;"><?= isset($b['ratings']['gameplay']) && $b['ratings']['gameplay'] !== null ? e(number_format((float) $b['ratings']['gameplay'], 1)) . '/10' : '—' ?></td>
                    </tr>
                    <tr>
                        <td><?= isset($a['ratings']['deco']) && $a['ratings']['deco'] !== null ? e(number_format((float) $a['ratings']['deco'], 1)) . '/10' : '—' ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('level.rate_deco')) ?></td>
                        <td style="text-align: right;"><?= isset($b['ratings']['deco']) && $b['ratings']['deco'] !== null ? e(number_format((float) $b['ratings']['deco'], 1)) . '/10' : '—' ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="dll-grid dll-grid-2">
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= icon('tag', 16) ?> <?= e(__('level.tags_heading')) ?></h3>
            <div style="display: grid; gap: 12px;">
                <div>
                    <strong style="font-size: 0.85rem; display: block; margin-bottom: 6px;">#<?= (int) $a['position'] ?> <?= e((string) $a['name']) ?></strong>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        <?php foreach ((array) ($a['tags'] ?? []) as $t): ?>
                            <span class="dll-pill"><?= e((string) $t['name']) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <strong style="font-size: 0.85rem; display: block; margin-bottom: 6px;">#<?= (int) $b['position'] ?> <?= e((string) $b['name']) ?></strong>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        <?php foreach ((array) ($b['tags'] ?? []) as $t): ?>
                            <span class="dll-pill"><?= e((string) $t['name']) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= icon('users', 16) ?> <?= e(__('compare_levels.both_victors')) ?> (<?= count($both) ?>)</h3>
            <?php if ($both === []): ?>
                <p class="dll-muted" style="font-size: 0.88rem; margin: 0;"><?= e(__('compare_levels.no_both_victors')) ?></p>
            <?php else: ?>
                <ul class="dll-kv-list" style="margin: 0;">
                    <?php foreach ($both as $v): ?>
                        <li class="dll-kv-item">
                            <span style="display: inline-flex; align-items: center; gap: 6px;">
                                <?php if (!empty($v['country_code'])): ?><?= flag_img((string) $v['country_code']) ?><?php endif; ?>
                                <a href="<?= e(nav_url('players/' . (int) $v['id'])) ?>" style="font-weight: 700;"><?= e((string) $v['display_name']) ?></a>
                            </span>
                            <span class="dll-muted"><?= e(number_format((float) ($v['points'] ?? 0), 1)) ?> pts</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
