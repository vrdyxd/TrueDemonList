/**
 * True DemonList — Player Profile Interactive Tabs, Active Badge,
 * Points Simulator, "Path to Top-X", and Tag Bar Chart Filtering
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};

    function esc(val) {
        return String(val ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function t(key, params = {}) {
        return typeof window.__ === 'function' ? window.__(key, params) : key;
    }

    function initMainTabs() {
        const tabBtns = document.querySelectorAll('[data-profile-tab]');
        const panels = document.querySelectorAll('[data-profile-panel]');
        if (tabBtns.length === 0) return;

        function activate(tabName) {
            tabBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-profile-tab') === tabName));
            panels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-profile-panel') === tabName));
        }

        tabBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const name = btn.getAttribute('data-profile-tab');
                if (!name) return;
                activate(name);
                window.history.replaceState({}, '', `#tab-${name}`);
            });
        });

        const hash = window.location.hash.replace('#tab-', '');
        if (hash && document.querySelector(`[data-profile-tab="${CSS.escape(hash)}"]`)) {
            activate(hash);
        }
    }

    function initCompletedSubtabs() {
        const btns = document.querySelectorAll('[data-comp-subtab]');
        const panels = document.querySelectorAll('[data-comp-subpanel]');
        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-comp-subtab');
                btns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-comp-subtab') === key));
                panels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-comp-subpanel') === key));
            });
        });
    }

    function initActiveAchievementButtons() {
        document.querySelectorAll('[data-set-active-ach]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const achId = Number(btn.getAttribute('data-set-active-ach') || 0);
                try {
                    const resp = await fetch(`${CFG.basePath || ''}/api/account/active-achievement`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-Token': CFG.csrfToken || '',
                        },
                        body: JSON.stringify({ achievement_id: achId > 0 ? achId : null }),
                    });
                    if (resp.ok) {
                        window.location.reload();
                    }
                } catch {}
            });
        });
    }

    function initCalculator() {
        const data = window.DLL_PROFILE_CALC;
        if (!data) return;

        const basePts = Number(data.current_points || 0);
        const uncompleted = Array.isArray(data.uncompleted_levels) ? data.uncompleted_levels : [];
        const leaderboard = Array.isArray(data.leaderboard) ? data.leaderboard : [];

        const searchEl = document.getElementById('dll-calc-search');
        const listEl = document.getElementById('dll-calc-list');
        const gainEl = document.getElementById('dll-calc-gain');
        const newPtsEl = document.getElementById('dll-calc-new');
        const projRankEl = document.getElementById('dll-calc-rank');

        const selected = new Map(); // level.id -> { pts, mode }

        function projectRank(points) {
            if (leaderboard.length === 0) return '—';
            let rank = 1;
            for (const entry of leaderboard) {
                if (Number(entry.points) > points + 0.001) {
                    rank++;
                } else {
                    break;
                }
            }
            return `#${rank}`;
        }

        function updateSimulatorTotals() {
            let gain = 0;
            for (const entry of selected.values()) {
                gain += Number(entry.pts || 0);
            }
            const nextPts = basePts + gain;
            if (gainEl) gainEl.textContent = `+${gain.toFixed(2)}`;
            if (newPtsEl) newPtsEl.textContent = nextPts.toFixed(2);
            if (projRankEl) projRankEl.textContent = projectRank(nextPts);
        }

        function renderUncompleted(query = '') {
            if (!listEl) return;
            const q = query.trim().toLowerCase();
            const visible = uncompleted.filter((lv) =>
                !q || lv.name.toLowerCase().includes(q) || String(lv.position).includes(q)
            ).slice(0, 80);

            listEl.innerHTML = visible.map((lv) => {
                const sel = selected.get(lv.id);
                const fullPts = Number(lv.score_full || 0);
                const pctPts = lv.score_list_percent !== null && lv.score_list_percent !== undefined
                    ? Number(lv.score_list_percent)
                    : null;

                return `
                <div class="dll-calc-row">
                    <span><strong style="color:var(--accent);">#${Number(lv.position)}</strong> ${esc(lv.name)}</span>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button type="button" class="dll-btn dll-btn-sm ${sel && sel.mode === '100' ? 'dll-btn-primary' : ''}" data-calc-pick="${Number(lv.id)}" data-mode="100" data-pts="${fullPts}">
                            100% (+${fullPts.toFixed(2)})
                        </button>
                        ${pctPts !== null ? `
                        <button type="button" class="dll-btn dll-btn-sm ${sel && sel.mode === 'pct' ? 'dll-btn-primary' : ''}" data-calc-pick="${Number(lv.id)}" data-mode="pct" data-pts="${pctPts}">
                            ${Number(lv.requirement)}% (+${pctPts.toFixed(2)})
                        </button>` : ''}
                    </div>
                </div>`;
            }).join('');

            listEl.querySelectorAll('[data-calc-pick]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const id = Number(btn.getAttribute('data-calc-pick'));
                    const mode = btn.getAttribute('data-mode');
                    const pts = Number(btn.getAttribute('data-pts') || 0);
                    const cur = selected.get(id);
                    if (cur && cur.mode === mode) {
                        selected.delete(id);
                    } else {
                        selected.set(id, { mode, pts });
                    }
                    updateSimulatorTotals();
                    renderUncompleted(searchEl ? searchEl.value : '');
                });
            });
        }

        if (searchEl) {
            searchEl.addEventListener('input', () => renderUncompleted(searchEl.value));
        }
        renderUncompleted('');
        updateSimulatorTotals();

        // Path to Top-X solver
        const targetInput = document.getElementById('dll-path-target');
        const strategySelect = document.getElementById('dll-path-strategy');
        const pathOutput = document.getElementById('dll-path-output');

        function computePath() {
            if (!targetInput || !pathOutput) return;
            const targetRank = Math.max(1, parseInt(targetInput.value, 10) || 1);
            const strategy = strategySelect ? strategySelect.value : 'fewest';

            const targetEntry = leaderboard.find((e) => Number(e.rank) === targetRank) || leaderboard[leaderboard.length - 1];
            const threshold = targetEntry ? Number(targetEntry.points) : 0;
            const deficit = +(threshold - basePts + 0.01).toFixed(2);

            if (deficit <= 0 || (data.current_world_rank && Number(data.current_world_rank) <= targetRank)) {
                pathOutput.innerHTML = `<p class="dll-alert dll-alert-success" style="margin:10px 0 0;">${t('profile.calc_already_there', { rank: targetRank })}</p>`;
                return;
            }

            const sorted = [...uncompleted].sort((a, b) =>
                strategy === 'easiest'
                    ? Number(a.score_full) - Number(b.score_full)
                    : Number(b.score_full) - Number(a.score_full)
            );

            const maxPossible = sorted.reduce((acc, lv) => acc + Number(lv.score_full || 0), 0);
            if (maxPossible < deficit) {
                pathOutput.innerHTML = `<p class="dll-alert dll-alert-error" style="margin:10px 0 0;">${t('profile.calc_unreachable', { max: maxPossible.toFixed(2), rank: targetRank })}</p>`;
                return;
            }

            const chosen = [];
            let sum = 0;
            for (const lv of sorted) {
                if (sum >= deficit) break;
                const pts = Number(lv.score_full || 0);
                if (pts <= 0) continue;
                chosen.push(lv);
                sum += pts;
            }

            const itemsHtml = chosen.map((lv) =>
                `<span class="dll-completed-pill"><span class="dll-pos">#${Number(lv.position)}</span> ${esc(lv.name)} <span class="dll-pts">+${Number(lv.score_full).toFixed(2)}</span></span>`
            ).join('');

            pathOutput.innerHTML = `
                <p class="dll-muted" style="margin:10px 0 8px;">${esc(t('profile.calc_need_more_pts', { pts: deficit.toFixed(2), rank: targetRank, threshold: threshold.toFixed(2) }))}</p>
                <p style="margin:0 0 10px;font-weight:700;">${esc(t('profile.calc_recommended', { count: chosen.length }))}</p>
                <div class="dll-completed-grid">${itemsHtml}</div>
            `;
        }

        if (targetInput) targetInput.addEventListener('input', computePath);
        if (strategySelect) strategySelect.addEventListener('change', computePath);
        computePath();
    }

    function initTagChartFilter() {
        const filterBtns = document.querySelectorAll('[data-tag-cat-filter]');
        const rows = document.querySelectorAll('[data-tag-bar-cat]');
        filterBtns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const cat = btn.getAttribute('data-tag-cat-filter');
                filterBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
                rows.forEach((row) => {
                    const match = cat === 'all' || row.getAttribute('data-tag-bar-cat') === cat;
                    row.style.display = match ? 'grid' : 'none';
                });
            });
        });
    }

    function init() {
        initMainTabs();
        initCompletedSubtabs();
        initActiveAchievementButtons();
        initCalculator();
        initTagChartFilter();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
