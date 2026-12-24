<?php
declare(strict_types=1);

$tier = (string) ($tier ?? 'all');
$pool = (array) ($pool ?? []);
$leaderboard = (array) ($leaderboard ?? []);
$isDemo = !empty($isDemo);
$user = $user ?? null;
$defaultName = is_array($user) ? (string) ($user['display_name'] ?: $user['username']) : '';

$tiers = [
    'all' => __('filters.tier_all'),
    'main' => __('list.tier_main_badge'),
    'extended' => __('list.tier_extended_badge'),
    'advanced' => __('list.tier_advanced_badge'),
    'unbounded' => __('list.tier_unbounded_badge'),
];

$poolJson = json_encode(
    $pool,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>

<section class="dll-card dll-hero" style="margin-bottom: 18px;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;">
        <div>
            <h1 style="margin: 0 0 6px; display: flex; align-items: center; gap: 10px;">
                <?= icon('arrow-up', 26) ?> <span><?= e(__('higher_lower.title')) ?></span>
            </h1>
            <p class="dll-muted" style="margin: 0; max-width: 68ch;"><?= e(__('higher_lower.subtitle')) ?></p>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
            <div class="dll-card" style="padding: 10px 16px; text-align: center; min-width: 112px;">
                <small class="dll-muted" style="display: block; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em;"><?= e(__('higher_lower.streak')) ?></small>
                <strong id="hl-streak" style="font-size: 1.55rem; color: var(--accent);">0</strong>
            </div>
            <div class="dll-card" style="padding: 10px 16px; text-align: center; min-width: 112px;">
                <small class="dll-muted" style="display: block; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.05em;"><?= e(__('higher_lower.best_local')) ?></small>
                <strong id="hl-best" style="font-size: 1.55rem;">0</strong>
            </div>
        </div>
    </div>

    <div class="dll-tabs" style="margin: 16px 0 0;">
        <?php foreach ($tiers as $tk => $tl): ?>
            <a class="dll-tab-btn <?= $tier === $tk ? 'is-active' : '' ?>" href="<?= e(url('higher-lower?tier=' . $tk . ($isDemo ? '&demo=1' : ''))) ?>">
                <?= e($tl) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if (count($pool) < 2): ?>
    <section class="dll-card" style="text-align: center; padding: 36px 20px;">
        <p class="dll-muted" style="margin: 0;"><?= e(__('higher_lower.not_enough')) ?></p>
    </section>
<?php else: ?>
    <style>
        .hl-stage {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
            gap: 18px;
            align-items: stretch;
            margin-bottom: 18px;
        }
        @media (max-width: 820px) {
            .hl-stage { grid-template-columns: 1fr; }
            .hl-vs-wrap { padding: 4px 0; }
        }
        .hl-card {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 18px;
            transition: border-color 220ms ease, box-shadow 220ms ease, transform 220ms ease;
        }
        .hl-card.is-correct { border-color: var(--success) !important; box-shadow: 0 0 28px rgba(34, 197, 94, 0.25); }
        .hl-card.is-wrong { border-color: var(--danger) !important; box-shadow: 0 0 28px rgba(239, 68, 68, 0.28); }
        .hl-thumb {
            position: relative;
            aspect-ratio: 16 / 9;
            border-radius: 14px;
            overflow: hidden;
            background: var(--bg-elevated);
            border: 1px solid var(--card-border);
        }
        .hl-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .hl-rank-big {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 14px;
            background: var(--accent-soft);
            border: 1px solid var(--accent);
            color: var(--accent);
            font-size: 2rem;
            font-weight: 900;
            letter-spacing: -0.02em;
            min-width: 118px;
        }
        .hl-vs-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hl-vs-badge {
            width: 56px;
            height: 56px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            font-weight: 900;
            font-size: 1rem;
            background: var(--card-bg);
            border: 2px solid var(--accent);
            color: var(--accent);
            box-shadow: 0 8px 24px var(--accent-glow);
            transition: background-color 200ms ease, color 200ms ease, border-color 200ms ease;
        }
        .hl-vs-badge.is-ok { background: var(--success); border-color: var(--success); color: #fff; }
        .hl-vs-badge.is-bad { background: var(--danger); border-color: var(--danger); color: #fff; }
        .hl-btn-col { display: grid; gap: 10px; margin-top: auto; }
        .hl-choice-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            font-size: 0.96rem;
            font-weight: 800;
            width: 100%;
        }
    </style>

    <div class="hl-stage" id="hl-stage">
        <!-- Left Level (Known Rank) -->
        <article class="dll-card hl-card" id="hl-left-card">
            <div class="hl-thumb">
                <img id="hl-left-img" src="" alt="">
            </div>
            <div>
                <h2 id="hl-left-name" style="margin: 0 0 4px; font-size: 1.45rem;">—</h2>
                <div id="hl-left-meta" class="dll-muted" style="font-size: 0.88rem;">—</div>
            </div>
            <div id="hl-left-tags" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>
            <div style="margin-top: auto; padding-top: 8px; display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <div>
                    <small class="dll-muted" style="display: block; font-size: 0.78rem;"><?= e(__('higher_lower.rank_label')) ?></small>
                    <strong id="hl-left-pts" style="font-size: 0.95rem; color: var(--text-muted);">—</strong>
                </div>
                <span class="hl-rank-big" id="hl-left-rank">#1</span>
            </div>
        </article>

        <!-- Center VS Badge -->
        <div class="hl-vs-wrap">
            <div class="hl-vs-badge" id="hl-vs">VS</div>
        </div>

        <!-- Right Level (Mystery Rank) -->
        <article class="dll-card hl-card" id="hl-right-card">
            <div class="hl-thumb">
                <img id="hl-right-img" src="" alt="">
            </div>
            <div>
                <h2 id="hl-right-name" style="margin: 0 0 4px; font-size: 1.45rem;">—</h2>
                <div id="hl-right-meta" class="dll-muted" style="font-size: 0.88rem;">—</div>
            </div>
            <div id="hl-right-tags" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>

            <div id="hl-right-reveal" style="display: none; align-items: center; justify-content: space-between; gap: 10px; padding-top: 8px;">
                <div>
                    <small class="dll-muted" style="display: block; font-size: 0.78rem;"><?= e(__('higher_lower.rank_label')) ?></small>
                    <strong id="hl-right-pts" style="font-size: 0.95rem; color: var(--text-muted);">—</strong>
                </div>
                <span class="hl-rank-big" id="hl-right-rank">#?</span>
            </div>

            <div class="hl-btn-col" id="hl-controls">
                <small class="dll-muted" style="text-align: center;"><?= e(__('higher_lower.vs_hint')) ?></small>
                <button type="button" id="hl-btn-higher" class="dll-btn dll-btn-primary hl-choice-btn">
                    <?= icon('arrow-up', 17) ?> <span><?= e(__('higher_lower.higher_btn')) ?></span>
                </button>
                <button type="button" id="hl-btn-lower" class="dll-btn hl-choice-btn">
                    <?= icon('arrow-down', 17) ?> <span><?= e(__('higher_lower.lower_btn')) ?></span>
                </button>
            </div>
        </article>
    </div>

    <p class="dll-muted" style="text-align: center; font-size: 0.82rem; margin: 0 0 18px;"><?= e(__('higher_lower.keys_hint')) ?></p>

    <!-- Game Over Banner -->
    <section class="dll-card" id="hl-gameover" style="display: none; margin-bottom: 18px; border-color: var(--accent);">
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
            <div>
                <h2 style="margin: 0 0 6px;"><?= e(__('higher_lower.game_over')) ?></h2>
                <p id="hl-gameover-summary" class="dll-muted" style="margin: 0;"></p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                <?php if (!$isDemo): ?>
                    <div id="hl-save-wrap" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <input id="hl-player-name" type="text" class="dll-input" style="width: 180px;" placeholder="<?= e(__('higher_lower.your_name')) ?>" value="<?= e($defaultName) ?>">
                        <button type="button" id="hl-save-btn" class="dll-btn dll-btn-sm"><?= icon('trophy', 14) ?> <?= e(__('higher_lower.save_score')) ?></button>
                    </div>
                <?php endif; ?>
                <button type="button" id="hl-restart-btn" class="dll-btn dll-btn-primary">
                    <?= icon('refresh', 15) ?> <span><?= e(__('higher_lower.play_again')) ?></span>
                </button>
            </div>
        </div>
    </section>

    <script>
    (() => {
        const POOL = <?= $poolJson ?: '[]' ?>;
        const TIER = <?= json_encode($tier) ?>;
        const CFG = window.DLL_CONFIG || {};
        const BEST_KEY = `dll_hl_best_${TIER}`;
        const TXT = {
            correct: <?= json_encode(__('higher_lower.correct')) ?>,
            wrong: <?= json_encode(__('higher_lower.wrong')) ?>,
            finalStreak: <?= json_encode(__('higher_lower.final_streak')) ?>,
            scoreSaved: <?= json_encode(__('higher_lower.score_saved')) ?>,
        };

        const $ = (id) => document.getElementById(id);
        let streak = 0;
        let best = Number(localStorage.getItem(BEST_KEY) || 0);
        let leftLv = null;
        let rightLv = null;
        let locked = false;
        let recentIds = [];

        $('hl-best').textContent = String(best);

        function pickRandom(excludeIds) {
            const avail = POOL.filter((lv) => !excludeIds.includes(lv.id));
            const src = avail.length > 0 ? avail : POOL.filter((lv) => lv.id !== excludeIds[0]);
            return src[Math.floor(Math.random() * src.length)];
        }

        function renderTags(el, tags) {
            el.innerHTML = '';
            (tags || []).slice(0, 4).forEach((t) => {
                const span = document.createElement('span');
                span.className = 'dll-pill';
                span.style.fontSize = '0.74rem';
                span.textContent = t;
                el.appendChild(span);
            });
        }

        function renderCard(side, lv) {
            const img = $(`hl-${side}-img`);
            if (lv.thumbnail_url) {
                img.src = lv.thumbnail_url;
                img.style.display = 'block';
            } else {
                img.removeAttribute('src');
                img.style.display = 'none';
            }
            img.alt = lv.name;
            $(`hl-${side}-name`).textContent = lv.name;
            const metaParts = [];
            if (lv.publisher) metaParts.push(`by ${lv.publisher}`);
            if (lv.verifier) metaParts.push(`Verifier: ${lv.verifier}`);
            $(`hl-${side}-meta`).textContent = metaParts.join(' · ') || '—';
            renderTags($(`hl-${side}-tags`), lv.tags);
            $(`hl-${side}-pts`).textContent = `${Number(lv.score_full || 0).toFixed(2)} pts`;
            $(`hl-${side}-rank`).textContent = `#${lv.position}`;
        }

        function startNewGame() {
            streak = 0;
            locked = false;
            recentIds = [];
            $('hl-streak').textContent = '0';
            $('hl-gameover').style.display = 'none';
            const saveWrap = $('hl-save-wrap');
            if (saveWrap) saveWrap.style.display = 'flex';
            const saveBtn = $('hl-save-btn');
            if (saveBtn) saveBtn.disabled = false;

            leftLv = pickRandom([]);
            rightLv = pickRandom([leftLv.id]);
            recentIds = [leftLv.id, rightLv.id];
            showRound();
        }

        function showRound() {
            locked = false;
            $('hl-left-card').classList.remove('is-correct', 'is-wrong');
            $('hl-right-card').classList.remove('is-correct', 'is-wrong');
            $('hl-vs').classList.remove('is-ok', 'is-bad');
            $('hl-vs').textContent = 'VS';

            renderCard('left', leftLv);
            renderCard('right', rightLv);
            $('hl-right-reveal').style.display = 'none';
            $('hl-controls').style.display = 'grid';
        }

        function guess(pickHigher) {
            if (locked || !leftLv || !rightLv) return;
            locked = true;

            // Higher on Demonlist means smaller rank number (#1 > #5)
            const isHigher = rightLv.position < leftLv.position;
            const ok = (pickHigher && isHigher) || (!pickHigher && !isHigher);

            $('hl-controls').style.display = 'none';
            $('hl-right-reveal').style.display = 'flex';

            if (ok) {
                streak++;
                $('hl-streak').textContent = String(streak);
                if (streak > best) {
                    best = streak;
                    localStorage.setItem(BEST_KEY, String(best));
                    $('hl-best').textContent = String(best);
                }
                $('hl-right-card').classList.add('is-correct');
                $('hl-vs').classList.add('is-ok');
                $('hl-vs').textContent = '✓';

                setTimeout(() => {
                    leftLv = rightLv;
                    recentIds.push(leftLv.id);
                    if (recentIds.length > Math.min(12, Math.max(2, POOL.length - 1))) {
                        recentIds = recentIds.slice(-Math.min(8, POOL.length - 1));
                    }
                    rightLv = pickRandom([leftLv.id, ...recentIds]);
                    showRound();
                }, 900);
            } else {
                $('hl-right-card').classList.add('is-wrong');
                $('hl-vs').classList.add('is-bad');
                $('hl-vs').textContent = '✕';
                $('hl-gameover-summary').textContent =
                    `${TXT.wrong} ${rightLv.name} (#${rightLv.position}) vs ${leftLv.name} (#${leftLv.position}). ${TXT.finalStreak}: ${streak}`;
                $('hl-gameover').style.display = 'block';
                const saveWrap = $('hl-save-wrap');
                if (saveWrap) saveWrap.style.display = streak > 0 ? 'flex' : 'none';
            }
        }

        $('hl-btn-higher').addEventListener('click', () => guess(true));
        $('hl-btn-lower').addEventListener('click', () => guess(false));
        $('hl-restart-btn').addEventListener('click', startNewGame);

        document.addEventListener('keydown', (e) => {
            if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
            if (!locked && (e.key === 'ArrowUp' || e.key === 'w' || e.key === 'W')) {
                e.preventDefault();
                guess(true);
            } else if (!locked && (e.key === 'ArrowDown' || e.key === 's' || e.key === 'S')) {
                e.preventDefault();
                guess(false);
            } else if ($('hl-gameover').style.display === 'block' && (e.key === 'Enter' || e.key === ' ')) {
                e.preventDefault();
                startNewGame();
            }
        });

        const saveBtn = $('hl-save-btn');
        if (saveBtn) {
            saveBtn.addEventListener('click', async () => {
                if (streak < 1) return;
                saveBtn.disabled = true;
                try {
                    const r = await fetch(`${CFG.basePath || ''}/api/higher-lower/score`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrfToken || '' },
                        body: JSON.stringify({
                            player_name: ($('hl-player-name')?.value || 'Guest').trim(),
                            tier: TIER,
                            streak,
                        }),
                    });
                    const d = await r.json();
                    if (r.ok && d.ok) {
                        if (window.DLLToast) window.DLLToast(TXT.scoreSaved, 'success');
                        setTimeout(() => window.location.reload(), 650);
                        return;
                    }
                    if (window.DLLToast) window.DLLToast(d.error || 'Error', 'error');
                } catch {}
                saveBtn.disabled = false;
            });
        }

        startNewGame();
    })();
    </script>
<?php endif; ?>

<!-- Higher or Lower Leaderboard -->
<section class="dll-card">
    <h2 style="margin: 0 0 12px; display: flex; align-items: center; gap: 8px;">
        <?= icon('trophy', 18) ?> <span><?= e(__('higher_lower.leaderboard')) ?></span>
    </h2>
    <?php if ($leaderboard === []): ?>
        <p class="dll-muted" style="margin: 0;"><?= e(__('higher_lower.no_scores')) ?></p>
    <?php else: ?>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(__('stats.col_player')) ?></th>
                        <th><?= e(__('filters.tier')) ?></th>
                        <th><?= e(__('higher_lower.streak')) ?></th>
                        <th><?= e(__('common.status')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($leaderboard as $idx => $row): ?>
                        <tr>
                            <td><strong>#<?= $idx + 1 ?></strong></td>
                            <td><strong><?= e((string) $row['player_name']) ?></strong></td>
                            <td><span class="dll-pill"><?= e(ucfirst((string) ($row['tier'] ?? 'all'))) ?></span></td>
                            <td><strong style="color: var(--accent);"><?= (int) ($row['streak'] ?? 0) ?></strong></td>
                            <td class="dll-muted"><?= e(substr((string) ($row['created_at'] ?? ''), 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
