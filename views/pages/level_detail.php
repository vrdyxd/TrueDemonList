<?php
declare(strict_types=1);

use App\Core\View;

$rank = (int) $level['position'];
$isDemo = !empty($isDemo);
$demoSuffix = $isDemo ? '?demo=1' : '';
$hasAnim = !empty($level['banner']['is_animated']);
$topClass = $rank === 1 ? 'is-top1' : ($rank === 2 ? 'is-top2' : ($rank === 3 ? 'is-top3' : ''));
$rating = (array) ($level['community_rating'] ?? []);
$history = (array) ($level['position_history'] ?? []);
$similar = (array) ($level['similar_levels'] ?? []);
$records = (array) ($level['records'] ?? []);
$ytId = $level['youtube_id'] ?? null;
$tierLabel = __('list.tier_' . (string) ($level['tier'] ?? 'main') . '_badge');
?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('?demo=1')) ?>">← <?= e(__('common.back_home')) ?></a>
    </div>
<?php endif; ?>

<!-- Level Hero Section (with Banner + Hover Animation, Clickable Creators/Verifier, Lazy Video) -->
<section class="dll-level-hero <?= $hasAnim ? 'has-animated-banner' : '' ?>" data-banner-card>
    <?= View::renderPartial('partials/level_banner', ['banner' => $level['banner'] ?? [], 'showBadge' => true]) ?>

    <div class="dll-level-hero-grid">
        <div>
            <div class="dll-rank-nav">
                <span class="dll-rank-pill <?= $topClass ?>" style="position: static;">#<?= $rank ?></span>
                <span class="dll-badge"><?= e($tierLabel) ?></span>

                <?php if (!empty($level['prev_rank'])): ?>
                    <a class="dll-btn dll-btn-sm" href="<?= e(url('demons/' . (int) $level['prev_rank']) . $demoSuffix) ?>">
                        <?= icon('chevron-left', 13) ?> #<?= (int) $level['prev_rank'] ?>
                    </a>
                <?php endif; ?>
                <?php if (!empty($level['next_rank'])): ?>
                    <a class="dll-btn dll-btn-sm" href="<?= e(url('demons/' . (int) $level['next_rank']) . $demoSuffix) ?>">
                        #<?= (int) $level['next_rank'] ?> <?= icon('chevron-right', 13) ?>
                    </a>
                <?php endif; ?>

                <button
                    type="button"
                    id="dll-hero-fav-btn"
                    class="dll-fav-btn <?= !empty($level['is_favorite']) ? 'is-active' : '' ?>"
                    data-fav-toggle="<?= (int) $level['id'] ?>"
                    aria-label="<?= e(__('list.favorite_add')) ?>"
                ><?= icon(!empty($level['is_favorite']) ? 'heart-filled' : 'heart', 16) ?></button>

                <?php
                $cardThumb = (string) ($level['thumbnail_url'] ?? '');
                if ($cardThumb === '' && $ytId !== null) {
                    $cardThumb = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
                }
                $bannerStill = (string) ($level['banner']['still_url'] ?? '');
                if ($cardThumb === '' && $bannerStill !== '') {
                    $cardThumb = $bannerStill;
                }
                $cardFallbackThumb = ($bannerStill !== '' && $bannerStill !== $cardThumb) ? $bannerStill : '';
                ?>
                <button
                    type="button"
                    class="dll-btn dll-btn-sm"
                    data-share-card-level="<?= e((string) json_encode([
                        'rank' => $rank,
                        'name' => (string) $level['name'],
                        'publisher' => (string) ($level['publisher'] ?? ''),
                        'verifier' => (string) ($level['verifier'] ?? ''),
                        'score_full' => number_format((float) $level['score_full'], 2),
                        'req' => (int) $level['requirement'],
                        'score_list' => $level['score_list_percent'] !== null ? number_format((float) $level['score_list_percent'], 2) . ' pts' : '100% only',
                        'victors' => (int) ($level['victor_count'] ?? 0),
                        'enjoyment' => isset($rating['fun']) && $rating['fun'] !== null ? number_format((float) $rating['fun'], 1) : '',
                        'length' => format_length_mmss((string) ($level['level_length'] ?? '')),
                        'level_id' => (string) ($level['level_id'] ?? ''),
                        'thumbnail' => $cardThumb,
                        'fallback_thumbnail' => $cardFallbackThumb,
                        'site' => (string) \App\Core\Config::get('list.name', 'True DemonList'),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
                ><?= icon('camera', 13) ?> <span>PNG</span></button>

                <button
                    type="button"
                    class="dll-btn dll-btn-sm"
                    data-copy-text="<?= e(\App\Core\Config::publicUrl('overlay/level/' . $rank)) ?>"
                    data-copy-msg="<?= e(__('tools.obs_copied')) ?>"
                    title="<?= e(__('tools.obs_widget')) ?>"
                ><?= icon('tv', 13) ?> <span>OBS</span></button>

                <?php if (\App\Core\Session::userId() !== null): ?>
                    <form method="post" action="<?= e(url('todo/action')) ?>" style="display: inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="act" value="add">
                        <input type="hidden" name="demon_id" value="<?= (int) $level['id'] ?>">
                        <button type="submit" class="dll-btn dll-btn-sm" title="<?= e(__('todo.add_level')) ?>">
                            <?= icon('bookmark', 13) ?> <span>To-Do</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <h1><?= e((string) $level['name']) ?></h1>

            <div class="dll-creators-line">
                <span><?= e(__('level.creators')) ?>:</span>
                <?php foreach ((array) ($level['creators'] ?? []) as $creatorName): ?>
                    <a
                        class="dll-creator-link"
                        href="<?= e(url('creators/' . rawurlencode((string) $creatorName) . $demoSuffix)) ?>"
                    ><?= e((string) $creatorName) ?></a>
                <?php endforeach; ?>
            </div>

            <div class="dll-creators-line">
                <span><?= e(__('level.verifier')) ?>:</span>
                <?php if (!empty($level['verifier'])): ?>
                    <?php
                    $verifierHref = !empty($level['verifier_user_id'])
                        ? url('players/' . (int) $level['verifier_user_id'] . $demoSuffix)
                        : url('creators/' . rawurlencode((string) $level['verifier']) . $demoSuffix);
                    ?>
                    <a class="dll-creator-link" href="<?= e($verifierHref) ?>"><?= e((string) $level['verifier']) ?></a>
                <?php else: ?>
                    <span>—</span>
                <?php endif; ?>

                <?php if (!empty($level['publisher'])): ?>
                    <span style="margin-left: 6px;"><?= e(__('level.publisher')) ?>:</span>
                    <a
                        class="dll-creator-link"
                        href="<?= e(url('creators/' . rawurlencode((string) $level['publisher']) . $demoSuffix)) ?>"
                    ><?= e((string) $level['publisher']) ?></a>
                <?php endif; ?>
            </div>

            <?php if (!empty($level['description'])): ?>
                <p class="dll-muted" style="margin: 12px 0 0; max-width: 62ch;">
                    <?= e((string) $level['description']) ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Lazy Click-to-Play Verification Video -->
        <div>
            <?php if ($ytId !== null): ?>
                <div id="dll-video-facade" class="dll-video-facade" data-youtube-id="<?= e($ytId) ?>" role="button" tabindex="0" aria-label="<?= e(__('level.play_verification')) ?>">
                    <img src="https://i.ytimg.com/vi/<?= e($ytId) ?>/hqdefault.jpg" alt="<?= e((string) $level['name']) ?>" loading="lazy">
                    <button type="button" class="dll-video-play-btn" aria-label="<?= e(__('level.play_verification')) ?>">▶</button>
                </div>
            <?php elseif (!empty($level['video_url'])): ?>
                <a class="dll-btn dll-btn-primary" href="<?= e((string) $level['video_url']) ?>" target="_blank" rel="noopener noreferrer">
                    ▶ <?= e(__('level.open_youtube')) ?> ↗
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 8-Tile Info Block: ID | Password | Length | Objects | Version | Total Score | List % Score | Victors -->
<dl class="dll-info-grid">
    <div class="dll-info-tile">
        <dt><?= e(__('level.id')) ?></dt>
        <dd>
            <span><?= e($level['level_id'] !== '' ? (string) $level['level_id'] : '—') ?></span>
            <?php if ($level['level_id'] !== ''): ?>
                <button type="button" id="dll-copy-level-id" class="dll-btn dll-btn-sm" data-copy-value="<?= e((string) $level['level_id']) ?>">
                    <?= e(__('common.copy')) ?>
                </button>
            <?php endif; ?>
        </dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.password')) ?></dt>
        <dd><?= e($level['level_password'] !== '' ? (string) $level['level_password'] : __('level.password_free')) ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.length')) ?></dt>
        <dd><?= e($level['level_length'] !== '' ? format_length_mmss((string) $level['level_length']) : '—') ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.total_score')) ?></dt>
        <dd style="color: var(--text);"><?= e(number_format((float) $level['score_full'], 2)) ?></dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.list_percent_score', ['req' => (int) $level['requirement']])) ?></dt>
        <dd>
            <?php if ($level['score_list_percent'] !== null): ?>
                <?= e(number_format((float) $level['score_list_percent'], 2)) ?>
            <?php else: ?>
                <span class="dll-muted" style="font-size: 0.86rem;"><?= e(__('level.no_list_percent')) ?></span>
            <?php endif; ?>
        </dd>
    </div>

    <div class="dll-info-tile">
        <dt><?= e(__('level.victors_count')) ?></dt>
        <dd><?= (int) ($level['victor_count'] ?? 0) ?></dd>
    </div>

    <div class="dll-info-tile" style="grid-column: 1 / -1;">
        <dt><?= e(__('level.song')) ?></dt>
        <dd style="flex-wrap: wrap; gap: 10px;">
            <span><?= !empty($level['song']) ? e((string) $level['song']) : '—' ?></span>
            <?php if (!empty($level['song_id'])): ?>
                <div style="display: inline-flex; align-items: center; gap: 6px; margin-left: auto;">
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        data-copy-text="<?= e((string) $level['song_id']) ?>"
                        data-copy-msg="<?= e(__('level.song_id_copied', ['id' => (string) $level['song_id']])) ?>"
                        title="<?= e(__('level.copy_song_id')) ?>"
                    >
                        <?= icon('copy', 13) ?> <span>NG ID: <?= e((string) $level['song_id']) ?></span>
                    </button>
                    <a
                        class="dll-btn dll-btn-sm"
                        href="https://www.newgrounds.com/audio/listen/<?= e(rawurlencode((string) $level['song_id'])) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Newgrounds"
                    >
                        <?= icon('external', 13) ?>
                    </a>
                </div>
            <?php endif; ?>
        </dd>
    </div>
</dl>

<!-- Clickable Level Tags -->
<section class="dll-card" style="margin-bottom: 20px; padding: 16px 20px;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
        <span class="dll-section-label" style="margin: 0;"><?= e(__('level.tags_heading')) ?>:</span>
        <?php if (!empty($level['tags'])): ?>
            <?php foreach ((array) $level['tags'] as $tag): ?>
                <a
                    class="dll-tag-chip"
                    href="<?= e(url('list?tags=' . rawurlencode((string) $tag['slug']) . ($isDemo ? '&demo=1' : ''))) ?>"
                >
                    <span><?= e((string) $tag['name']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <span class="dll-muted" style="font-size: 0.88rem;"><?= e(__('level.no_tags')) ?></span>
        <?php endif; ?>
    </div>
</section>

<!-- Position History + Community Rating (Victors Only) -->
<div class="dll-detail-columns">
    <section class="dll-card">
        <h2 style="margin: 0;"><?= e(__('level.position_history')) ?></h2>

        <?php if ($history === []): ?>
            <p class="dll-muted" style="margin-top: 12px;"><?= e(__('level.history_empty')) ?></p>
        <?php else: ?>
            <?php
            // Build lightweight inline SVG polyline (rank #1 at top)
            $ranks = array_map(static fn (array $h): int => (int) $h['new_position'], $history);
            $minR = max(1, min($ranks));
            $maxR = max($minR + 1, max($ranks));
            $countH = count($history);
            $svgW = 540;
            $svgH = 150;
            $padX = 34;
            $padY = 20;
            $pts = [];
            foreach ($history as $i => $h) {
                $x = $countH === 1 ? $svgW / 2 : $padX + (($svgW - 2 * $padX) * $i / ($countH - 1));
                $yRatio = ((int) $h['new_position'] - $minR) / max(1, $maxR - $minR);
                $y = $padY + $yRatio * ($svgH - 2 * $padY);
                $hDate = substr((string) ($h['changed_at'] ?? date('Y-m-d')), 0, 10);
                $pts[] = [round($x, 1), round($y, 1), (int) $h['new_position'], $hDate];
            }
            $polyStr = implode(' ', array_map(static fn (array $p): string => $p[0] . ',' . $p[1], $pts));
            ?>
            <div class="dll-history-chart">
                <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" width="100%" height="100%" role="img" aria-label="<?= e(__('level.position_history')) ?>">
                    <line x1="<?= $padX ?>" y1="<?= $padY ?>" x2="<?= $svgW - $padX ?>" y2="<?= $padY ?>" stroke="var(--card-border)" stroke-dasharray="4 4"/>
                    <line x1="<?= $padX ?>" y1="<?= $svgH - $padY ?>" x2="<?= $svgW - $padX ?>" y2="<?= $svgH - $padY ?>" stroke="var(--card-border)" stroke-dasharray="4 4"/>
                    <text x="4" y="<?= $padY + 4 ?>" fill="var(--text-muted)" font-size="11" font-weight="700">#<?= $minR ?></text>
                    <text x="4" y="<?= $svgH - $padY + 4 ?>" fill="var(--text-muted)" font-size="11" font-weight="700">#<?= $maxR ?></text>
                    <?php if (count($pts) > 1): ?>
                        <polyline fill="none" stroke="var(--accent)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="<?= e($polyStr) ?>"/>
                    <?php endif; ?>
                    <?php foreach ($pts as $p): ?>
                        <a href="<?= e(nav_url('time-machine?date=' . rawurlencode((string) $p[3]))) ?>" style="cursor: pointer;">
                            <circle cx="<?= $p[0] ?>" cy="<?= $p[1] ?>" r="6" fill="var(--accent)" stroke="var(--card-bg)" stroke-width="2">
                                <title>#<?= $p[2] ?> (<?= e((string) $p[3]) ?>) — Time Machine</title>
                            </circle>
                        </a>
                    <?php endforeach; ?>
                </svg>
            </div>

            <div class="dll-table-wrap">
                <table class="dll-table">
                    <thead>
                        <tr>
                            <th><?= e(__('level.history_date')) ?></th>
                            <th><?= e(__('level.history_change')) ?></th>
                            <th><?= e(__('level.history_note')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_reverse($history) as $h): ?>
                            <tr>
                                <td><?= e(substr((string) ($h['created_at'] ?? ''), 0, 10)) ?></td>
                                <td>
                                    <span class="dll-pill"><?= e(__('level.history_action_' . (string) ($h['action'] ?? 'moved'))) ?></span>
                                    <?php if ($h['old_position'] !== null): ?>
                                        #<?= (int) $h['old_position'] ?> → <strong>#<?= (int) $h['new_position'] ?></strong>
                                    <?php else: ?>
                                        <strong>#<?= (int) $h['new_position'] ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td class="dll-muted"><?= e((string) ($h['note'] ?? '—')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="dll-card">
        <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 10px;">
            <h2 style="margin: 0;"><?= e(__('level.community_rating')) ?></h2>
            <span class="dll-pill" id="dll-rating-overall">
                <?= (int) ($rating['votes_count'] ?? 0) > 0 ? e(number_format((float) ($rating['avg_overall'] ?? 0), 2) . ' / 10') : '—' ?>
            </span>
        </div>

        <p class="dll-muted" style="font-size: 0.84rem; margin: 6px 0 0;">
            <?= e(__('level.votes_count', ['count' => (int) ($rating['votes_count'] ?? 0)])) ?> · <?= e(__('level.victors_only')) ?>
        </p>

        <div class="dll-rating-bars">
            <?php
            $bars = [
                'gameplay' => ['label' => __('level.gameplay'), 'val' => (float) ($rating['avg_gameplay'] ?? 0)],
                'decoration' => ['label' => __('level.decoration'), 'val' => (float) ($rating['avg_decoration'] ?? 0)],
                'fun' => ['label' => __('level.fun'), 'val' => (float) ($rating['avg_fun'] ?? 0)],
            ];
            foreach ($bars as $key => $b): ?>
                <div class="dll-rating-row">
                    <div class="dll-rating-head">
                        <span><?= e($b['label']) ?></span>
                        <span data-rating-num="<?= e($key) ?>"><?= (int) ($rating['votes_count'] ?? 0) > 0 ? e(number_format($b['val'], 2) . ' / 10') : '—' ?></span>
                    </div>
                    <div class="dll-progress-track">
                        <div class="dll-progress-fill" data-rating-bar="<?= e($key) ?>" style="width: <?= min(100, max(0, $b['val'] * 10)) ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($rating['can_vote']) && !$isDemo): ?>
            <?php
            $uVote = (array) ($rating['user_vote'] ?? []);
            $vG = (int) ($uVote['gameplay'] ?? 8);
            $vD = (int) ($uVote['decoration'] ?? 8);
            $vF = (int) ($uVote['fun'] ?? 8);
            ?>
            <form id="dll-rating-form" class="dll-rate-form" method="post" action="<?= e(url('api/levels/' . $rank . '/rate')) ?>">
                <?= csrf_field() ?>
                <div class="dll-rate-slider-row">
                    <label for="rate-g"><?= e(__('level.gameplay')) ?></label>
                    <input id="rate-g" type="range" name="gameplay" min="1" max="10" value="<?= $vG ?>">
                    <span data-slider-val="gameplay"><?= $vG ?></span>
                </div>
                <div class="dll-rate-slider-row">
                    <label for="rate-d"><?= e(__('level.decoration')) ?></label>
                    <input id="rate-d" type="range" name="decoration" min="1" max="10" value="<?= $vD ?>">
                    <span data-slider-val="decoration"><?= $vD ?></span>
                </div>
                <div class="dll-rate-slider-row">
                    <label for="rate-f"><?= e(__('level.fun')) ?></label>
                    <input id="rate-f" type="range" name="fun" min="1" max="10" value="<?= $vF ?>">
                    <span data-slider-val="fun"><?= $vF ?></span>
                </div>
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm"><?= e(__('level.rate_submit')) ?></button>
                <small id="dll-rating-msg" class="dll-muted"></small>
            </form>
        <?php else: ?>
            <p class="dll-notice" style="margin-top: 14px;">
                <?= e(!empty($isLoggedIn) ? __('level.victors_only') : __('level.rate_login_hint')) ?>
            </p>
        <?php endif; ?>
    </section>
</div>

<!-- Similar Levels (based on shared tags) -->
<section class="dll-card" style="margin-bottom: 20px;">
    <h2 style="margin: 0;"><?= e(__('level.similar_levels')) ?></h2>
    <?php if ($similar === []): ?>
        <p class="dll-muted" style="margin-top: 10px;"><?= e(__('level.similar_empty')) ?></p>
    <?php else: ?>
        <div class="dll-similar-grid">
            <?php foreach ($similar as $sim): ?>
                <a class="dll-similar-card <?= !empty($sim['banner']['is_animated']) ? 'has-animated-banner' : '' ?>" href="<?= e((string) $sim['url']) ?>" data-banner-card>
                    <?= View::renderPartial('partials/level_banner', ['banner' => $sim['banner'] ?? [], 'showBadge' => false]) ?>
                    <strong style="color: var(--accent);">#<?= (int) $sim['position'] ?> <?= e((string) $sim['name']) ?></strong>
                    <small class="dll-muted">
                        <?= e((string) $sim['publisher']) ?> · <?= e(__('level.shared_tags', ['count' => (int) $sim['shared_tags']])) ?>
                    </small>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Clean Headerless Records List (SVG Flags, Clickable [Clan] & Player, Progress %, Proof) -->
<section class="dll-card">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;">
        <h2 style="margin: 0;"><?= e(__('level.records')) ?> (<?= count($records) ?>)</h2>
        <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e(url('submit?type=completion&demon=' . rawurlencode((string) $level['name']))) ?>">
            + <?= e(__('level.submit_your_record')) ?>
        </a>
    </div>

    <?php if ($records === []): ?>
        <p class="dll-muted" style="margin-top: 12px;"><?= e(__('level.records_empty')) ?></p>
    <?php else: ?>
        <div class="dll-records-list">
            <?php foreach ($records as $rec): ?>
                <?php
                $pName = trim((string) ($rec['display_name'] ?? '')) !== ''
                    ? (string) $rec['display_name']
                    : (string) ($rec['player_name'] ?? '');
                $pHref = !empty($rec['user_id'])
                    ? url('players/' . (int) $rec['user_id']) . $demoSuffix
                    : (!empty($rec['username'])
                        ? url('players/' . rawurlencode((string) $rec['username'])) . $demoSuffix
                        : ($pName !== '' ? url('players/' . rawurlencode($pName)) . $demoSuffix : null));
                $clanTag = trim((string) ($rec['clan_tag'] ?? ''));
                $clanSlug = trim((string) ($rec['clan_slug'] ?? ''));
                $clanHref = $clanTag !== ''
                    ? ($clanSlug !== ''
                        ? url('clans/' . rawurlencode($clanSlug)) . $demoSuffix
                        : url('clans?q=' . rawurlencode($clanTag) . ($isDemo ? '&demo=1' : '')))
                    : null;
                ?>
                <div class="dll-record-row">
                    <div class="dll-record-player">
                        <?php if (!empty($rec['country_code'])): ?>
                            <?= flag_img((string) $rec['country_code'], null, 22) ?>
                        <?php endif; ?>
                        <?php if ($clanTag !== '' && $clanHref !== null): ?>
                            <a class="dll-clan-tag" href="<?= e($clanHref) ?>">[<?= e($clanTag) ?>]</a>
                        <?php endif; ?>
                        <?php if ($pHref !== null): ?>
                            <a href="<?= e($pHref) ?>" style="font-weight: 700; color: var(--text);"><?= e($pName) ?></a>
                        <?php else: ?>
                            <strong><?= e($pName) ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($rec['is_verifier_record'])): ?>
                            <span class="dll-pill is-success"><?= e(__('level.verifier_tag')) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="dll-record-right">
                        <strong style="<?= (int) $rec['progress'] >= 100 ? 'color: var(--success);' : '' ?>">
                            <?= (int) $rec['progress'] ?>%
                        </strong>
                        <?php if (!empty($rec['video_url'])): ?>
                            <a class="dll-btn dll-btn-sm" href="<?= e((string) $rec['video_url']) ?>" target="_blank" rel="noopener noreferrer" title="<?= e(__('level.record_video')) ?>">▶</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if (!empty($commentsEnabled) && !$isDemo): ?>
    <section class="dll-card" style="margin-top: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
            <h2 style="margin: 0;"><?= icon('message', 18) ?> <?= e(__('level.comments_title')) ?> (<?= count($comments ?? []) ?>)</h2>
            <div style="display: flex; gap: 6px;">
                <a class="dll-btn dll-btn-sm" href="<?= e(url('demons/' . $rank)) ?>"><?= e(__('notifications.filter_all')) ?></a>
                <a class="dll-btn dll-btn-sm" href="<?= e(url('demons/' . $rank . '?comments_filter=victors')) ?>"><?= e(__('level.victors_only')) ?></a>
            </div>
        </div>
        <?php if (!empty($isLoggedIn)): ?>
            <form method="post" action="<?= e(url('api/levels/' . $rank . '/comments')) ?>" class="dll-form-stack" style="margin: 14px 0;">
                <?= csrf_field() ?>
                <textarea name="body" rows="2" class="dll-input" required minlength="2" maxlength="1000" placeholder="<?= e(__('level.comment_placeholder')) ?>"></textarea>
                <button type="submit" class="dll-btn dll-btn-primary dll-btn-sm" style="justify-self: start;"><?= e(__('level.comment_post_btn')) ?></button>
            </form>
        <?php endif; ?>
        <?php foreach ((array) ($comments ?? []) as $cm): ?>
            <div style="padding: 10px 0; border-top: 1px solid var(--card-border);">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
                    <img class="dll-avatar-sm" src="<?= e((string) $cm['avatar_resolved']) ?>" alt="">
                    <strong><?= e((string) $cm['display_name']) ?></strong>
                    <?php if (!empty($cm['is_victor'])): ?><span class="dll-pill is-success">Victor</span><?php endif; ?>
                    <small class="dll-muted"><?= e(substr((string) $cm['created_at'], 0, 16)) ?></small>
                </div>
                <p style="margin: 0; font-size: 0.9rem;"><?= e((string) $cm['body']) ?></p>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<script src="<?= e(asset('assets/js/level-detail.js')) ?>" defer></script>
