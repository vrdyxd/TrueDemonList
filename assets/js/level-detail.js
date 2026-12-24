/**
 * True DemonList — Level Detail Page Interactions
 * (Lazy YouTube facade, ID copy, Favorite toggle, Victors-only Community Rating)
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};
    const GUEST_FAVS_KEY = 'dll_guest_favorites_v2';

    function initVideoFacade() {
        const facade = document.getElementById('dll-video-facade');
        if (!facade) return;
        const ytId = facade.getAttribute('data-youtube-id');
        if (!ytId) return;

        facade.addEventListener('click', () => {
            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(ytId)}?autoplay=1&rel=0`;
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
            iframe.allowFullscreen = true;
            facade.innerHTML = '';
            facade.appendChild(iframe);
        }, { once: true });
    }

    function initCopyLevelId() {
        const btn = document.getElementById('dll-copy-level-id');
        if (!btn) return;
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-copy-value');
            if (!id) return;
            try {
                await navigator.clipboard.writeText(id);
                const old = btn.textContent;
                btn.textContent = typeof window.__ === 'function' ? window.__('common.copied') : 'Copied!';
                setTimeout(() => { btn.textContent = old; }, 1500);
            } catch {}
        });
    }

    function initHeroFavorite() {
        const btn = document.getElementById('dll-hero-fav-btn');
        if (!btn) return;
        const demonId = Number(btn.getAttribute('data-fav-toggle'));
        if (!demonId) return;

        const heartSvg = (filled) => `<svg class="dll-icon" width="16" height="16" viewBox="0 0 24 24" fill="${filled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;

        if (!CFG.isLoggedIn) {
            try {
                const arr = JSON.parse(localStorage.getItem(GUEST_FAVS_KEY) || '[]');
                const set = new Set(Array.isArray(arr) ? arr.map(Number) : []);
                if (set.has(demonId)) {
                    btn.classList.add('is-active');
                    btn.innerHTML = heartSvg(true);
                }
            } catch {}
        }

        btn.addEventListener('click', async () => {
            if (!CFG.isLoggedIn) {
                try {
                    const arr = JSON.parse(localStorage.getItem(GUEST_FAVS_KEY) || '[]');
                    const set = new Set(Array.isArray(arr) ? arr.map(Number) : []);
                    const active = !set.has(demonId);
                    if (active) set.add(demonId); else set.delete(demonId);
                    localStorage.setItem(GUEST_FAVS_KEY, JSON.stringify([...set]));
                    btn.classList.toggle('is-active', active);
                    btn.innerHTML = heartSvg(active);
                } catch {}
                return;
            }

            const endpoint = CFG.endpoints && CFG.endpoints.toggleFavorite;
            if (!endpoint) return;
            try {
                const resp = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': CFG.csrfToken || '',
                    },
                    body: JSON.stringify({ demon_id: demonId }),
                });
                const data = await resp.json();
                if (resp.ok && data.ok) {
                    const active = Boolean(data.is_favorite);
                    btn.classList.toggle('is-active', active);
                    btn.innerHTML = heartSvg(active);
                }
            } catch {}
        });
    }

    function initCommunityRatingForm() {
        const form = document.getElementById('dll-rating-form');
        if (!form) return;

        form.querySelectorAll('input[type="range"]').forEach((slider) => {
            const out = form.querySelector(`[data-slider-val="${slider.name}"]`);
            if (out) {
                slider.addEventListener('input', () => { out.textContent = slider.value; });
            }
        });

        form.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const endpoint = form.getAttribute('action');
            const msgEl = document.getElementById('dll-rating-msg');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (!endpoint) return;

            if (submitBtn) submitBtn.disabled = true;
            try {
                const resp = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-Token': CFG.csrfToken || '',
                    },
                    body: JSON.stringify({
                        gameplay: Number(form.elements.gameplay.value),
                        decoration: Number(form.elements.decoration.value),
                        fun: Number(form.elements.fun.value),
                    }),
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) {
                    if (msgEl) msgEl.textContent = data.error || 'Error';
                    return;
                }

                const r = data.community_rating;
                if (r) {
                    const setBar = (key, val) => {
                        const num = document.querySelector(`[data-rating-num="${key}"]`);
                        const bar = document.querySelector(`[data-rating-bar="${key}"]`);
                        if (num) num.textContent = `${Number(val).toFixed(2)} / 10`;
                        if (bar) bar.style.width = `${Math.min(100, Math.max(0, Number(val) * 10))}%`;
                    };
                    setBar('gameplay', r.avg_gameplay);
                    setBar('decoration', r.avg_decoration);
                    setBar('fun', r.avg_fun);
                    const overall = document.getElementById('dll-rating-overall');
                    if (overall) overall.textContent = `${Number(r.avg_overall).toFixed(2)} / 10`;
                }
                if (msgEl) msgEl.textContent = typeof window.__ === 'function' ? window.__('level.rate_saved') : 'Saved!';
            } catch {
                if (msgEl) msgEl.textContent = 'Network error.';
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    function init() {
        initVideoFacade();
        initCopyLevelId();
        initHeroFavorite();
        initCommunityRatingForm();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
