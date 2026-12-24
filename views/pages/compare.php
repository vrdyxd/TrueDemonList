<?php
declare(strict_types=1);
$cmp = (array) ($compare ?? []);
$ready = !empty($cmp['ready']);
$isDemo = !empty($isDemo);
$playerOptions = (array) ($playerOptions ?? []);
?>

<section class="dll-card dll-hero">
    <h1 style="margin: 0 0 6px;"><?= icon('compare', 24) ?> <?= e(__('compare.title')) ?></h1>
    <p class="dll-muted" style="margin: 0 0 16px;"><?= e(__('compare.subtitle')) ?></p>

    <form method="get" action="<?= e(url('compare')) ?>" class="dll-grid dll-grid-3" style="align-items: end;">
        <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
        <div class="dll-field">
            <label for="cmp-p1"><?= e(__('compare.player1')) ?></label>
            <input id="cmp-p1" type="text" name="p1" class="dll-input" list="dll-compare-players" value="<?= e((string) ($p1Query ?? '')) ?>" placeholder="username / ID">
        </div>
        <div class="dll-field">
            <label for="cmp-p2"><?= e(__('compare.player2')) ?></label>
            <input id="cmp-p2" type="text" name="p2" class="dll-input" list="dll-compare-players" value="<?= e((string) ($p2Query ?? '')) ?>" placeholder="username / ID">
        </div>
        <button type="submit" class="dll-btn dll-btn-primary"><?= icon('compare', 15) ?> <?= e(__('compare.btn')) ?></button>
    </form>

    <?php if ($playerOptions !== []): ?>
        <datalist id="dll-compare-players">
            <?php foreach ($playerOptions as $po): ?>
                <option value="<?= e((string) $po['username']) ?>"><?= e((string) $po['display_name']) ?> (<?= e(number_format((float) $po['points'], 1)) ?> pts)</option>
            <?php endforeach; ?>
        </datalist>
    <?php endif; ?>
</section>

<?php if ($ready): ?>
    <?php
    $p1 = $cmp['p1'];
    $p2 = $cmp['p2'];
    $diff = (float) ($cmp['points_diff'] ?? 0);
    $h1 = !empty($p1['hardest']['position']) ? (int) $p1['hardest']['position'] : null;
    $h2 = !empty($p2['hardest']['position']) ? (int) $p2['hardest']['position'] : null;
    $r1 = !empty($p1['world_rank']) ? (int) $p1['world_rank'] : null;
    $r2 = !empty($p2['world_rank']) ? (int) $p2['world_rank'] : null;
    $c1 = (int) ($cmp['count1'] ?? 0);
    $c2 = (int) ($cmp['count2'] ?? 0);
    $v1 = (int) ($p1['tabs']['verified_total'] ?? 0);
    $v2 = (int) ($p2['tabs']['verified_total'] ?? 0);
    $m1 = count((array) ($p1['tabs']['completed']['main'] ?? []));
    $m2 = count((array) ($p2['tabs']['completed']['main'] ?? []));
    $e1 = count((array) ($p1['tabs']['completed']['extended'] ?? []));
    $e2 = count((array) ($p2['tabs']['completed']['extended'] ?? []));
    $a1 = count((array) ($p1['tabs']['completed']['advanced'] ?? []));
    $a2 = count((array) ($p2['tabs']['completed']['advanced'] ?? []));
    $u1 = count((array) ($p1['tabs']['completed']['unbounded'] ?? [])) + count((array) ($p1['tabs']['completed']['legacy'] ?? []));
    $u2 = count((array) ($p2['tabs']['completed']['unbounded'] ?? [])) + count((array) ($p2['tabs']['completed']['legacy'] ?? []));
    ?>
    <div class="dll-grid dll-grid-2" style="margin-bottom: 18px;">
        <?php foreach ([$p1, $p2] as $p): ?>
            <section class="dll-card" style="display: flex; align-items: center; gap: 14px;">
                <img class="dll-avatar-lg" style="width: 64px; height: 64px;" src="<?= e((string) $p['avatar_url']) ?>" alt="">
                <div style="min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                        <?php if (!empty($p['country_code'])): ?>
                            <?= flag_img((string) $p['country_code'], (string) ($p['country_name'] ?? '')) ?>
                        <?php endif; ?>
                        <a href="<?= e(nav_url('players/' . (int) $p['id'])) ?>" style="font-size: 1.15rem; font-weight: 800;"><?= e((string) $p['display_name']) ?></a>
                    </div>
                    <div style="color: var(--accent); font-weight: 800; font-size: 1.05rem;">
                        <?= e(number_format((float) $p['points'], 2)) ?> pts · #<?= e((string) ($p['world_rank'] ?? '—')) ?>
                    </div>
                    <small class="dll-muted">
                        <?= e(__('compare.hardest')) ?>: <?= !empty($p['hardest']) ? '#' . (int) $p['hardest']['position'] . ' ' . e((string) $p['hardest']['name']) : '—' ?>
                    </small>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <!-- Head-to-Head Metrics Comparison Table (Points, Rank, Hardest, Completed, Main List, Verified) -->
    <section class="dll-card" style="margin-bottom: 18px;">
        <h2 style="margin: 0 0 12px;"><?= icon('chart', 18) ?> <?= e(__('compare.stats_breakdown')) ?></h2>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr>
                        <th><?= e((string) $p1['display_name']) ?></th>
                        <th style="text-align: center;"><?= e(__('compare.metric')) ?></th>
                        <th style="text-align: right;"><?= e((string) $p2['display_name']) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="<?= (float) $p1['points'] > (float) $p2['points'] ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?= e(number_format((float) $p1['points'], 2)) ?> pts
                        </td>
                        <td style="text-align: center;" class="dll-muted">
                            <?= e(__('profile.points')) ?>
                            (<?= $diff >= 0 ? '+' : '' ?><?= e(number_format($diff, 2)) ?>)
                        </td>
                        <td style="text-align: right; <?= (float) $p2['points'] > (float) $p1['points'] ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?= e(number_format((float) $p2['points'], 2)) ?> pts
                        </td>
                    </tr>
                    <tr>
                        <td style="<?= ($r1 !== null && ($r2 === null || $r1 < $r2)) ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?= $r1 !== null ? '#' . $r1 : '—' ?>
                        </td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('profile.world_rank')) ?></td>
                        <td style="text-align: right; <?= ($r2 !== null && ($r1 === null || $r2 < $r1)) ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?= $r2 !== null ? '#' . $r2 : '—' ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="<?= ($h1 !== null && ($h2 === null || $h1 < $h2)) ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?php if (!empty($p1['hardest'])): ?>
                                <a href="<?= e((string) $p1['hardest']['url']) ?>">#<?= $h1 ?> <?= e((string) $p1['hardest']['name']) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td style="text-align: center;" class="dll-muted">
                            <?= e(__('compare.hardest')) ?>
                            <?php if ($h1 !== null && $h2 !== null): ?>
                                <?php if ($h1 < $h2): ?>
                                    <span class="dll-pill is-success" style="margin-left: 4px;"><?= e((string) $p1['display_name']) ?> (+<?= $h2 - $h1 ?>)</span>
                                <?php elseif ($h2 < $h1): ?>
                                    <span class="dll-pill is-success" style="margin-left: 4px;"><?= e((string) $p2['display_name']) ?> (+<?= $h1 - $h2 ?>)</span>
                                <?php else: ?>
                                    <span class="dll-pill" style="margin-left: 4px;">=</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right; <?= ($h2 !== null && ($h1 === null || $h2 < $h1)) ? 'color: var(--accent); font-weight: 800;' : '' ?>">
                            <?php if (!empty($p2['hardest'])): ?>
                                <a href="<?= e((string) $p2['hardest']['url']) ?>">#<?= $h2 ?> <?= e((string) $p2['hardest']['name']) ?></a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td style="<?= $c1 > $c2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $c1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('stats.col_completed')) ?> (100%)</td>
                        <td style="text-align: right; <?= $c2 > $c1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $c2 ?></td>
                    </tr>
                    <tr>
                        <td style="<?= $m1 > $m2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $m1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('filters.tier_main')) ?></td>
                        <td style="text-align: right; <?= $m2 > $m1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $m2 ?></td>
                    </tr>
                    <tr>
                        <td style="<?= $e1 > $e2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $e1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('filters.tier_extended')) ?></td>
                        <td style="text-align: right; <?= $e2 > $e1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $e2 ?></td>
                    </tr>
                    <tr>
                        <td style="<?= $a1 > $a2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $a1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('filters.tier_advanced')) ?></td>
                        <td style="text-align: right; <?= $a2 > $a1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $a2 ?></td>
                    </tr>
                    <tr>
                        <td style="<?= $u1 > $u2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $u1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('filters.tier_unbounded')) ?></td>
                        <td style="text-align: right; <?= $u2 > $u1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $u2 ?></td>
                    </tr>
                    <tr>
                        <td style="<?= $v1 > $v2 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $v1 ?></td>
                        <td style="text-align: center;" class="dll-muted"><?= e(__('profile.verified')) ?></td>
                        <td style="text-align: right; <?= $v2 > $v1 ? 'color: var(--accent); font-weight: 800;' : '' ?>"><?= $v2 ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div class="dll-grid dll-grid-3">
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= e(__('compare.shared')) ?> (<?= count($cmp['shared']) ?>)</h3>
            <?php if ($cmp['shared'] === []): ?>
                <p class="dll-muted" style="font-size: 0.86rem;">—</p>
            <?php else: ?>
                <ul class="dll-kv-list">
                    <?php foreach ($cmp['shared'] as $lv): ?>
                        <li class="dll-kv-item"><a href="<?= e((string) $lv['url']) ?>">#<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= e(__('compare.only_p', ['name' => (string) $p1['display_name']])) ?> (<?= count($cmp['only1']) ?>)</h3>
            <?php if ($cmp['only1'] === []): ?>
                <p class="dll-muted" style="font-size: 0.86rem;">—</p>
            <?php else: ?>
                <ul class="dll-kv-list">
                    <?php foreach ($cmp['only1'] as $lv): ?>
                        <li class="dll-kv-item"><a href="<?= e((string) $lv['url']) ?>">#<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="dll-card">
            <h3 style="margin-top: 0;"><?= e(__('compare.only_p', ['name' => (string) $p2['display_name']])) ?> (<?= count($cmp['only2']) ?>)</h3>
            <?php if ($cmp['only2'] === []): ?>
                <p class="dll-muted" style="font-size: 0.86rem;">—</p>
            <?php else: ?>
                <ul class="dll-kv-list">
                    <?php foreach ($cmp['only2'] as $lv): ?>
                        <li class="dll-kv-item"><a href="<?= e((string) $lv['url']) ?>">#<?= (int) $lv['position'] ?> <?= e((string) $lv['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php elseif (!$isDemo): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('compare.prompt')) ?></p>
        <a class="dll-btn dll-btn-primary" href="<?= e(url('compare?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
    </section>
<?php endif; ?>
