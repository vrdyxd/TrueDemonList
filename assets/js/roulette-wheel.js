/**
 * True DemonList — Classic Roulette & Photo-2/3 Wheel Spinner
 * Features:
 *  - All 4 tiers (Main, Extended, Advanced, Unbounded) + Custom Lists pool
 *  - Multi-tag selection chips
 *  - Clipped level thumbnail/preview backgrounds painted inside each wheel slice
 *  - Right-side pointer arrow, confetti burst, and Winner Modal with Close / Remove
 *  - Zero UI emojis (pure SVG / canvas)
 */
(() => {
    'use strict';

    const root = document.getElementById('dll-roulette-root');
    if (!root) return;
    const CFG = window.DLL_CONFIG || {};
    const isDemo = root.dataset.demo === '1';
    const basePath = CFG.basePath || '';
    const endpoint = (CFG.endpoints && CFG.endpoints.levels) || (basePath + '/api/levels');

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    async function fetchLevels({ tier = 'all', tags = [], rankMin = '', rankMax = '', maxItems = 150 }) {
        if (String(tier).startsWith('custom:')) {
            const slug = String(tier).slice(7);
            const resp = await fetch(`${basePath}/api/custom-lists/${encodeURIComponent(slug)}/levels`);
            const data = await resp.json();
            let items = Array.isArray(data.items) ? data.items : [];
            if (rankMin !== '' && Number(rankMin) > 0) items = items.filter((lv) => Number(lv.position) >= Number(rankMin));
            if (rankMax !== '' && Number(rankMax) > 0) items = items.filter((lv) => Number(lv.position) <= Number(rankMax));
            return items.slice(0, maxItems);
        }

        const collected = [];
        let page = 1;
        while (collected.length < maxItems && page <= 5) {
            const qs = new URLSearchParams({ tier, per_page: '50', page: String(page) });
            if (tags.length > 0) qs.set('tags', tags.join(','));
            if (rankMin !== '' && Number(rankMin) > 0) qs.set('rank_min', String(Number(rankMin)));
            if (rankMax !== '' && Number(rankMax) > 0) qs.set('rank_max', String(Number(rankMax)));
            if (isDemo) qs.set('demo', '1');
            const resp = await fetch(`${endpoint}?${qs.toString()}`);
            const data = await resp.json();
            const items = Array.isArray(data.items) ? data.items : [];
            collected.push(...items);
            if (!data.has_more || items.length === 0) break;
            page++;
        }
        return collected.slice(0, maxItems);
    }

    // ─── Mode Tabs ───────────────────────────────────────────────────────────
    const tabBtns = document.querySelectorAll('[data-roulette-tab]');
    const classicPanel = document.getElementById('dll-roulette-classic-panel');
    const wheelPanel = document.getElementById('dll-roulette-wheel-panel');

    function switchTab(mode) {
        tabBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-roulette-tab') === mode));
        if (classicPanel) classicPanel.style.display = mode === 'classic' ? '' : 'none';
        if (wheelPanel) wheelPanel.style.display = mode === 'wheel' ? '' : 'none';
        if (mode === 'wheel') drawWheel();
    }
    tabBtns.forEach((b) => b.addEventListener('click', () => switchTab(b.getAttribute('data-roulette-tab'))));

    // Multi-tag chip helper
    function bindMultiTagGroup(selector, attrName) {
        const selected = new Set();
        document.querySelectorAll(selector).forEach((btn) => {
            btn.addEventListener('click', () => {
                const slug = btn.getAttribute(attrName);
                if (!slug) return;
                if (selected.has(slug)) selected.delete(slug);
                else selected.add(slug);
                btn.classList.toggle('is-active', selected.has(slug));
            });
        });
        return selected;
    }

    const classicTags = bindMultiTagGroup('[data-classic-tag]', 'data-classic-tag');
    const wheelTags = bindMultiTagGroup('[data-wheel-tag]', 'data-wheel-tag');

    // ═════════════════════════════════════════════════════════════════════════
    // PART 1: CLASSIC ROULETTE
    // ═════════════════════════════════════════════════════════════════════════
    const tierEl = document.getElementById('dll-roulette-tier');
    const rankMinEl = document.getElementById('dll-roulette-rank-min');
    const rankMaxEl = document.getElementById('dll-roulette-rank-max');
    const maxSkipsEl = document.getElementById('dll-roulette-max-skips');
    const skipStepEl = document.getElementById('dll-roulette-skip-step');
    const seedEl = document.getElementById('dll-roulette-seed');
    const codeEl = document.getElementById('dll-roulette-savecode');
    const startBtn = document.getElementById('dll-roulette-start');
    const stage = document.getElementById('dll-roulette-stage');
    const scoreEl = document.getElementById('dll-roulette-score');
    const skipsEl = document.getElementById('dll-roulette-skips');
    const targetEl = document.getElementById('dll-roulette-target');
    const poolCountEl = document.getElementById('dll-roulette-pool-count');
    const nameEl = document.getElementById('dll-roulette-name');
    const metaEl = document.getElementById('dll-roulette-meta');
    const pctInput = document.getElementById('dll-roulette-pct');
    const skipBtn = document.getElementById('dll-roulette-skip');
    const msgEl = document.getElementById('dll-roulette-msg');

    let pool = [];
    let score = 0;
    let target = 1;
    let skips = 0;
    let maxSkips = -1;
    let skipStep = 2;
    let highestPct = 0;
    let seedState = 1;

    function seededRandom() {
        seedState = (seedState * 1664525 + 1013904223) % 4294967296;
        return seedState / 4294967296;
    }

    function initSeed(str) {
        let h = 2166136261;
        for (let i = 0; i < str.length; i++) {
            h ^= str.charCodeAt(i);
            h = Math.imul(h, 16777619);
        }
        seedState = Math.abs(h) || 1337;
    }

    async function saveScoreToServer() {
        if (isDemo || highestPct <= 0) return;
        try {
            const tagsArr = [...classicTags];
            await fetch(`${basePath}/api/roulette/score`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CFG.csrfToken || '' },
                body: JSON.stringify({
                    source_mode: tierEl.value + (tagsArr.length ? ':' + tagsArr.join('+') : ''),
                    score_reached: highestPct,
                    levels_cleared: score,
                    skips_used: skips,
                    seed_code: seedEl.value.trim(),
                }),
            });
        } catch {}
    }

    function updateSkipUi() {
        const unlimited = maxSkips < 0;
        skipsEl.textContent = `${window.__('roulette.skips_label')}: ${skips} / ${unlimited ? '∞' : maxSkips}`;
        skipBtn.disabled = !unlimited && skips >= maxSkips;
        skipBtn.textContent = `${window.__('roulette.skip')} (+${skipStep}%)`;
    }

    function pickNext() {
        if (pool.length === 0 || target > 100) {
            stage.style.display = 'none';
            msgEl.textContent = window.__('roulette.finished', { score });
            saveScoreToServer();
            return;
        }
        const idx = Math.floor(seededRandom() * pool.length);
        const lv = pool.splice(idx, 1)[0];
        scoreEl.textContent = `${window.__('roulette.round_score')}: ${score}`;
        targetEl.textContent = window.__('roulette.need_pct', { pct: target });
        if (poolCountEl) poolCountEl.textContent = `${window.__('roulette.pool_left')}: ${pool.length}`;
        updateSkipUi();
        nameEl.textContent = `#${lv.position} ${lv.name}`;
        metaEl.textContent = `${lv.publisher || ''}${lv.verifier ? ' · ' + lv.verifier : ''}`;
        pctInput.min = String(target);
        pctInput.value = String(target);
    }

    async function startRun(loaded = null) {
        const tier = loaded ? loaded.tier : tierEl.value;
        const tags = loaded ? (loaded.tags || []) : [...classicTags];
        const rMin = loaded ? (loaded.rankMin || '') : rankMinEl.value.trim();
        const rMax = loaded ? (loaded.rankMax || '') : rankMaxEl.value.trim();
        maxSkips = loaded && loaded.maxSkips !== undefined ? Number(loaded.maxSkips) : parseInt(maxSkipsEl.value, 10);
        skipStep = loaded && loaded.skipStep !== undefined ? Number(loaded.skipStep) : (parseInt(skipStepEl.value, 10) || 2);

        msgEl.textContent = window.__('common.loading');
        try {
            pool = await fetchLevels({ tier, tags, rankMin: rMin, rankMax: rMax, maxItems: 150 });
            if (pool.length === 0) {
                msgEl.textContent = window.__('roulette.empty_pool');
                stage.style.display = 'none';
                return;
            }
            const seedStr = (loaded ? loaded.seed : seedEl.value.trim()) || String(Math.floor(Math.random() * 999999));
            seedEl.value = seedStr;
            initSeed(seedStr);
            score = loaded ? Number(loaded.score || 0) : 0;
            target = loaded ? Number(loaded.target || 1) : 1;
            skips = loaded ? Number(loaded.skips || 0) : 0;
            highestPct = loaded ? Number(loaded.highestPct || 0) : 0;
            msgEl.textContent = '';
            stage.style.display = 'block';
            pickNext();
        } catch {
            msgEl.textContent = window.__('roulette.empty_pool');
        }
    }

    if (startBtn) startBtn.addEventListener('click', () => startRun(null));
    document.getElementById('dll-roulette-next')?.addEventListener('click', () => {
        const entered = Math.max(target, Math.min(100, parseInt(pctInput.value, 10) || target));
        highestPct = Math.max(highestPct, entered);
        score++;
        target = entered + 1;
        pickNext();
    });
    if (skipBtn) skipBtn.addEventListener('click', () => {
        if (maxSkips >= 0 && skips >= maxSkips) return;
        skips++;
        target = Math.min(100, target + skipStep);
        pickNext();
    });
    document.getElementById('dll-roulette-stop')?.addEventListener('click', () => {
        stage.style.display = 'none';
        msgEl.textContent = window.__('roulette.finished', { score });
        saveScoreToServer();
    });
    document.getElementById('dll-roulette-exportcode')?.addEventListener('click', async () => {
        const state = {
            tier: tierEl.value, tags: [...classicTags], rankMin: rankMinEl.value.trim(), rankMax: rankMaxEl.value.trim(),
            seed: seedEl.value.trim(), score, target, skips, maxSkips, skipStep, highestPct,
        };
        const code = btoa(unescape(encodeURIComponent(JSON.stringify(state))));
        codeEl.value = code;
        try { await navigator.clipboard.writeText(code); } catch {}
        if (window.DLLToast) window.DLLToast(window.__('common.copied'), 'success');
    });
    document.getElementById('dll-roulette-loadcode')?.addEventListener('click', () => {
        try {
            const parsed = JSON.parse(decodeURIComponent(escape(atob(codeEl.value.trim()))));
            if (parsed && parsed.tier) {
                tierEl.value = parsed.tier;
                startRun(parsed);
            }
        } catch {
            if (window.DLLToast) window.DLLToast('Invalid save code', 'error');
        }
    });

    // ═════════════════════════════════════════════════════════════════════════
    // PART 2: PHOTO 2/3 WHEEL SPINNER (Clipped Thumbnails + Confetti Winner Modal)
    // ═════════════════════════════════════════════════════════════════════════
    const canvas = document.getElementById('dll-wheel-canvas');
    const ctx = canvas ? canvas.getContext('2d') : null;
    const wheelTierEl = document.getElementById('dll-wheel-tier');
    const wheelRankMinEl = document.getElementById('dll-wheel-rank-min');
    const wheelRankMaxEl = document.getElementById('dll-wheel-rank-max');
    const wheelLoadBtn = document.getElementById('dll-wheel-load');
    const wheelSpinBtn = document.getElementById('dll-wheel-spin');
    const wheelResetBtn = document.getElementById('dll-wheel-reset');
    const wheelSearchEl = document.getElementById('dll-wheel-search');
    const wheelChecklistEl = document.getElementById('dll-wheel-checklist');
    const wheelCountEl = document.getElementById('dll-wheel-count');
    const removedBox = document.getElementById('dll-wheel-removed-list');

    const winnerModal = document.getElementById('dll-wheel-winner-modal');
    const winnerBg = document.getElementById('dll-winner-bg');
    const winnerTitle = document.getElementById('dll-winner-title');
    const winnerOpen = document.getElementById('dll-winner-open');
    const winnerClose = document.getElementById('dll-winner-close');
    const winnerX = document.getElementById('dll-winner-x');
    const winnerRemove = document.getElementById('dll-winner-remove');
    const confettiCanvas = document.getElementById('dll-confetti-canvas');

    const FALLBACK_COLORS = ['#dc2626', '#2563eb', '#7c3aed', '#0891b2', '#059669', '#d97706', '#db2777', '#4f46e5'];
    const imgCache = new Map();

    let allPool = [];
    let selectedIds = new Set();
    let removedItems = [];
    let rotation = 0; // radians; right pointer sits at angle 0
    let spinning = false;
    let lastWinner = null;

    function getActiveLevels() {
        return allPool.filter((lv) => selectedIds.has(Number(lv.id)));
    }

    function preloadThumbnail(lv) {
        const src = lv.thumbnail_url || (lv.banner && lv.banner.static_url) || '';
        if (!src || imgCache.has(src)) return;
        const img = new Image();
        img.crossOrigin = 'anonymous';
        imgCache.set(src, { img, loaded: false });
        img.onload = () => {
            imgCache.set(src, { img, loaded: true });
            if (!spinning) drawWheel();
        };
        img.onerror = () => {
            imgCache.set(src, { img: null, loaded: false });
        };
        img.src = src;
    }

    function drawWheel() {
        if (!canvas || !ctx) return;
        const W = canvas.width;
        const H = canvas.height;
        const cx = W / 2;
        const cy = H / 2;
        const R = Math.min(cx, cy) - 8;
        ctx.clearRect(0, 0, W, H);

        const active = getActiveLevels();
        if (wheelCountEl) wheelCountEl.textContent = `${active.length} levels`;

        if (active.length === 0) {
            ctx.beginPath();
            ctx.arc(cx, cy, R, 0, Math.PI * 2);
            ctx.fillStyle = '#111827';
            ctx.fill();
            ctx.fillStyle = '#94a3b8';
            ctx.font = '700 15px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(window.__('roulette.wheel_empty'), cx, cy + 5);
            return;
        }

        const n = active.length;
        const step = (Math.PI * 2) / n;

        for (let i = 0; i < n; i++) {
            const lv = active[i];
            const a0 = rotation + i * step;
            const a1 = a0 + step;
            const mid = (a0 + a1) / 2;

            ctx.save();
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, R, a0, a1);
            ctx.closePath();
            ctx.clip();

            // Base slice color
            ctx.fillStyle = FALLBACK_COLORS[i % FALLBACK_COLORS.length];
            ctx.fill();

            // Clipped level thumbnail preview background (Photos 2 & 3 style)
            const src = lv.thumbnail_url || (lv.banner && lv.banner.static_url) || '';
            const cached = src ? imgCache.get(src) : null;
            if (cached && cached.loaded && cached.img) {
                ctx.save();
                ctx.translate(cx, cy);
                ctx.rotate(mid);
                const imgW = R * 1.45;
                const imgH = Math.max(R * 1.15, 2 * R * Math.sin(step / 2) * 1.25);
                try {
                    ctx.drawImage(cached.img, -R * 0.12, -imgH / 2, imgW, imgH);
                } catch {}
                ctx.restore();
                // Sleek dark contrast veil so label pops sharply
                const veil = ctx.createRadialGradient(cx, cy, R * 0.08, cx, cy, R);
                veil.addColorStop(0, 'rgba(6,10,18,0.58)');
                veil.addColorStop(1, 'rgba(6,10,18,0.28)');
                ctx.fillStyle = veil;
                ctx.fillRect(cx - R, cy - R, R * 2, R * 2);
            } else {
                const grad = ctx.createRadialGradient(cx, cy, 10, cx, cy, R);
                grad.addColorStop(0, 'rgba(0,0,0,0.45)');
                grad.addColorStop(1, 'rgba(0,0,0,0.12)');
                ctx.fillStyle = grad;
                ctx.fillRect(cx - R, cy - R, R * 2, R * 2);
            }

            // Radial level name
            ctx.translate(cx, cy);
            ctx.rotate(mid);
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            const fontSize = n > 24 ? 10 : (n > 14 ? 12 : (n > 7 ? 14 : 17));
            ctx.font = `800 ${fontSize}px Inter, system-ui, sans-serif`;
            ctx.shadowColor = 'rgba(0,0,0,0.92)';
            ctx.shadowBlur = 6;
            ctx.fillStyle = '#ffffff';
            const rawLabel = `${lv.name}`;
            const label = rawLabel.length > 22 ? rawLabel.slice(0, 21) + '...' : rawLabel;
            ctx.fillText(label, R - 18, 0);
            ctx.restore();

            // Crisp divider seam
            ctx.beginPath();
            ctx.moveTo(cx, cy);
            ctx.arc(cx, cy, R, a0, a1);
            ctx.closePath();
            ctx.strokeStyle = 'rgba(255,255,255,0.14)';
            ctx.lineWidth = 1.4;
            ctx.stroke();
        }

        // Subtle outer ring & clean center hub
        ctx.beginPath();
        ctx.arc(cx, cy, R, 0, Math.PI * 2);
        ctx.strokeStyle = 'rgba(255,255,255,0.18)';
        ctx.lineWidth = 3;
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(cx, cy, 14, 0, Math.PI * 2);
        ctx.fillStyle = '#0f172a';
        ctx.fill();
        ctx.strokeStyle = 'rgba(255,255,255,0.35)';
        ctx.lineWidth = 2;
        ctx.stroke();
    }

    function launchConfetti() {
        if (!confettiCanvas) return;
        const cCtx = confettiCanvas.getContext('2d');
        if (!cCtx) return;
        confettiCanvas.style.display = 'block';
        confettiCanvas.width = window.innerWidth;
        confettiCanvas.height = window.innerHeight;
        const colors = ['#f97316', '#6366f1', '#22d3ee', '#ec4899', '#22c55e', '#facc15'];
        const pieces = Array.from({ length: 85 }, () => ({
            x: window.innerWidth / 2 + (Math.random() - 0.5) * 260,
            y: window.innerHeight / 2 - 40,
            vx: (Math.random() - 0.5) * 11,
            vy: -4 - Math.random() * 9,
            size: 5 + Math.random() * 6,
            color: colors[Math.floor(Math.random() * colors.length)],
            rot: Math.random() * 6.28,
            vr: (Math.random() - 0.5) * 0.25,
            life: 0,
        }));
        function tick() {
            cCtx.clearRect(0, 0, confettiCanvas.width, confettiCanvas.height);
            let alive = false;
            for (const p of pieces) {
                p.life++;
                p.x += p.vx;
                p.y += p.vy;
                p.vy += 0.28;
                p.rot += p.vr;
                if (p.life < 95) {
                    alive = true;
                    cCtx.save();
                    cCtx.translate(p.x, p.y);
                    cCtx.rotate(p.rot);
                    cCtx.globalAlpha = Math.max(0, 1 - p.life / 95);
                    cCtx.fillStyle = p.color;
                    cCtx.fillRect(-p.size / 2, -p.size / 2, p.size, p.size * 0.6);
                    cCtx.restore();
                }
            }
            if (alive) requestAnimationFrame(tick);
            else confettiCanvas.style.display = 'none';
        }
        requestAnimationFrame(tick);
    }

    function openWinnerModal(lv) {
        lastWinner = lv;
        if (!winnerModal) return;
        const thumb = lv.thumbnail_url || (lv.banner && lv.banner.static_url) || '';
        if (winnerBg) winnerBg.style.backgroundImage = thumb ? `url("${thumb}")` : 'none';
        if (winnerTitle) winnerTitle.textContent = `#${Number(lv.position)} ${lv.name}`;
        if (winnerOpen) winnerOpen.href = lv.url || `${basePath}/demons/${Number(lv.position)}`;
        winnerModal.classList.add('is-open');
        launchConfetti();
    }

    function closeWinnerModal() {
        if (winnerModal) winnerModal.classList.remove('is-open');
    }

    if (winnerClose) winnerClose.addEventListener('click', closeWinnerModal);
    if (winnerX) winnerX.addEventListener('click', closeWinnerModal);
    if (winnerModal) winnerModal.addEventListener('click', (e) => { if (e.target === winnerModal) closeWinnerModal(); });
    if (winnerRemove) {
        winnerRemove.addEventListener('click', () => {
            if (lastWinner) {
                selectedIds.delete(Number(lastWinner.id));
                removedItems.unshift(lastWinner);
                renderRemoved();
                renderChecklist();
                drawWheel();
            }
            closeWinnerModal();
        });
    }

    function renderRemoved() {
        if (!removedBox) return;
        if (removedItems.length === 0) {
            removedBox.innerHTML = '';
            return;
        }
        removedBox.innerHTML = `<div class="dll-muted" style="font-size:0.8rem;margin-bottom:6px;">Removed (${removedItems.length}):</div>`
            + `<div style="display:flex;flex-wrap:wrap;gap:5px;">`
            + removedItems.map((lv) => `<span class="dll-pill" style="opacity:0.7;">#${Number(lv.position)} ${esc(lv.name)}</span>`).join('')
            + `</div>`;
    }

    function renderChecklist() {
        if (!wheelChecklistEl) return;
        const q = (wheelSearchEl?.value || '').trim().toLowerCase();
        const filtered = allPool.filter((lv) => !q || String(lv.name).toLowerCase().includes(q) || String(lv.position).includes(q));
        wheelChecklistEl.innerHTML = filtered.map((lv) => {
            const checked = selectedIds.has(Number(lv.id)) ? 'checked' : '';
            return `<label style="display:flex;align-items:center;gap:8px;padding:5px 7px;border-radius:7px;cursor:pointer;font-size:0.84rem;">
                <input type="checkbox" data-wheel-chk="${Number(lv.id)}" ${checked}>
                <strong style="min-width:34px;color:var(--accent);">#${Number(lv.position)}</strong>
                <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${esc(lv.name)}</span>
            </label>`;
        }).join('') || `<div class="dll-muted" style="padding:10px;font-size:0.84rem;">${esc(window.__('roulette.wheel_empty'))}</div>`;

        wheelChecklistEl.querySelectorAll('[data-wheel-chk]').forEach((chk) => {
            chk.addEventListener('change', () => {
                const id = Number(chk.getAttribute('data-wheel-chk'));
                if (chk.checked) selectedIds.add(id);
                else selectedIds.delete(id);
                drawWheel();
            });
        });
    }

    async function loadWheelPool() {
        if (wheelLoadBtn) wheelLoadBtn.disabled = true;
        try {
            allPool = await fetchLevels({
                tier: wheelTierEl ? wheelTierEl.value : 'all',
                tags: [...wheelTags],
                rankMin: wheelRankMinEl ? wheelRankMinEl.value.trim() : '',
                rankMax: wheelRankMaxEl ? wheelRankMaxEl.value.trim() : '',
                maxItems: 100,
            });
            allPool.forEach(preloadThumbnail);
            selectedIds = new Set(allPool.slice(0, Math.min(8, allPool.length)).map((lv) => Number(lv.id)));
            removedItems = [];
            renderRemoved();
            renderChecklist();
            drawWheel();
        } finally {
            if (wheelLoadBtn) wheelLoadBtn.disabled = false;
        }
    }

    if (wheelLoadBtn) wheelLoadBtn.addEventListener('click', loadWheelPool);
    if (wheelSearchEl) wheelSearchEl.addEventListener('input', renderChecklist);
    document.getElementById('dll-wheel-select-all')?.addEventListener('click', () => {
        selectedIds = new Set(allPool.map((lv) => Number(lv.id)));
        renderChecklist();
        drawWheel();
    });
    document.getElementById('dll-wheel-clear-all')?.addEventListener('click', () => {
        selectedIds.clear();
        renderChecklist();
        drawWheel();
    });
    document.getElementById('dll-wheel-random-8')?.addEventListener('click', () => {
        const copy = [...allPool].sort(() => Math.random() - 0.5).slice(0, 8);
        selectedIds = new Set(copy.map((lv) => Number(lv.id)));
        renderChecklist();
        drawWheel();
    });
    if (wheelResetBtn) {
        wheelResetBtn.addEventListener('click', () => {
            if (spinning) return;
            removedItems.forEach((lv) => selectedIds.add(Number(lv.id)));
            removedItems = [];
            renderRemoved();
            renderChecklist();
            drawWheel();
        });
    }

    if (wheelSpinBtn) {
        wheelSpinBtn.addEventListener('click', () => {
            const active = getActiveLevels();
            if (spinning || active.length === 0) return;
            spinning = true;
            wheelSpinBtn.disabled = true;

            const startRot = rotation;
            const extraSpins = (5 + Math.random() * 4) * Math.PI * 2;
            const targetRot = startRot + extraSpins + Math.random() * Math.PI * 2;
            const duration = 4200;
            const startTime = performance.now();

            function stepAnim(now) {
                const p = Math.min(1, (now - startTime) / duration);
                const eased = 1 - Math.pow(1 - p, 4);
                rotation = startRot + (targetRot - startRot) * eased;
                drawWheel();
                if (p < 1) {
                    requestAnimationFrame(stepAnim);
                    return;
                }
                spinning = false;
                wheelSpinBtn.disabled = false;

                // Right-side pointer sits at angle 0 radians
                const n = active.length;
                const slice = (Math.PI * 2) / n;
                const norm = ((0 - rotation) % (Math.PI * 2) + Math.PI * 2) % (Math.PI * 2);
                const winIdx = Math.floor(norm / slice) % n;
                const winner = active[winIdx];
                if (winner) openWinnerModal(winner);
            }
            requestAnimationFrame(stepAnim);
        });
    }

    loadWheelPool();
})();
