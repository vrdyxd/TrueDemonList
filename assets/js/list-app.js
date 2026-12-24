/**
 * True DemonList — Sticky Search, Filters, View Switcher & Lazy AJAX Loader
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};
    const VIEW_STORAGE_KEY = 'dll_list_view_mode_v2';
    const GUEST_FAVS_KEY = 'dll_guest_favorites_v2';

    const root = document.getElementById('dll-list-app');
    if (!root) return;

    const container = document.getElementById('dll-levels-container');
    const searchInput = document.getElementById('dll-search-input');
    const goRankInput = document.getElementById('dll-go-rank-input');
    const goRankBtn = document.getElementById('dll-go-rank-btn');
    const tierSelect = document.getElementById('dll-tier-select');
    const viewSelect = document.getElementById('dll-view-select');
    const sortSelect = document.getElementById('dll-sort-select');
    const filterToggleBtn = document.getElementById('dll-filter-toggle-btn');
    const filterPanel = document.getElementById('dll-filters-panel');
    const filterBadge = document.getElementById('dll-filter-badge');
    const creatorInput = document.getElementById('dll-filter-creator');
    const verifierInput = document.getElementById('dll-filter-verifier');
    const victorsMinInput = document.getElementById('dll-filter-victors-min');
    const victorsMaxInput = document.getElementById('dll-filter-victors-max');
    const rankMinInput = document.getElementById('dll-filter-rank-min');
    const rankMaxInput = document.getElementById('dll-filter-rank-max');
    const compFilterSelect = document.getElementById('dll-filter-completion');
    const filterUserInput = document.getElementById('dll-filter-user-target');
    const filterClanInput = document.getElementById('dll-filter-clan-target');
    const favsCheckbox = document.getElementById('dll-filter-favorites');
    const applyFiltersBtn = document.getElementById('dll-apply-filters-btn');
    const clearFiltersBtn = document.getElementById('dll-clear-filters-btn');
    const loadMoreBtn = document.getElementById('dll-load-more-btn');
    const loadMoreWrap = document.getElementById('dll-load-more-wrap');
    const countLabel = document.getElementById('dll-showing-count');

    const isDemo = root.dataset.demo === '1';
    let currentPage = Number(root.dataset.page || 1);
    let totalCount = Number(root.dataset.total || 0);
    let shownCount = container ? container.querySelectorAll('.dll-level-card').length : 0;
    let hasMore = root.dataset.hasMore === '1';
    let isLoading = false;
    let searchTimer = null;

    const selectedTags = new Set(
        (root.dataset.initialTags || '')
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean)
    );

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

    function getGuestFavorites() {
        try {
            const raw = localStorage.getItem(GUEST_FAVS_KEY);
            const arr = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(arr) ? arr.map(Number).filter((n) => n > 0) : []);
        } catch {
            return new Set();
        }
    }

    function saveGuestFavorites(set) {
        try {
            localStorage.setItem(GUEST_FAVS_KEY, JSON.stringify([...set]));
        } catch {}
    }

    function applyViewMode(mode) {
        const valid = ['list', 'grid', 'compact'];
        const next = valid.includes(mode) ? mode : 'list';
        if (container) container.dataset.view = next;
        if (viewSelect) viewSelect.value = next;
        try {
            localStorage.setItem(VIEW_STORAGE_KEY, next);
        } catch {}
    }

    function countActiveFilters() {
        let count = 0;
        if (tierSelect && tierSelect.value && tierSelect.value !== 'all') count++;
        if (creatorInput && creatorInput.value.trim()) count++;
        if (verifierInput && verifierInput.value.trim()) count++;
        if (victorsMinInput && victorsMinInput.value.trim()) count++;
        if (victorsMaxInput && victorsMaxInput.value.trim()) count++;
        if (rankMinInput && rankMinInput.value.trim()) count++;
        if (rankMaxInput && rankMaxInput.value.trim()) count++;
        if (compFilterSelect && compFilterSelect.value && compFilterSelect.value !== 'all') count++;
        if (favsCheckbox && favsCheckbox.checked) count++;
        count += selectedTags.size;
        return count;
    }

    function updateFilterBadge() {
        const n = countActiveFilters();
        if (filterBadge) {
            filterBadge.textContent = String(n);
            filterBadge.style.display = n > 0 ? 'inline-flex' : 'none';
        }
    }

    function buildQueryParams(page) {
        const params = new URLSearchParams();
        if (isDemo) params.set('demo', '1');
        params.set('page', String(page));

        if (searchInput && searchInput.value.trim()) params.set('q', searchInput.value.trim());
        if (tierSelect && tierSelect.value && tierSelect.value !== 'all') params.set('tier', tierSelect.value);
        if (sortSelect && sortSelect.value && sortSelect.value !== 'rank_asc') params.set('sort', sortSelect.value);
        if (creatorInput && creatorInput.value.trim()) params.set('creator', creatorInput.value.trim());
        if (verifierInput && verifierInput.value.trim()) params.set('verifier', verifierInput.value.trim());
        if (victorsMinInput && victorsMinInput.value.trim()) params.set('victors_min', victorsMinInput.value.trim());
        if (victorsMaxInput && victorsMaxInput.value.trim()) params.set('victors_max', victorsMaxInput.value.trim());
        if (rankMinInput && rankMinInput.value.trim()) params.set('rank_min', rankMinInput.value.trim());
        if (rankMaxInput && rankMaxInput.value.trim()) params.set('rank_max', rankMaxInput.value.trim());
        if (compFilterSelect && compFilterSelect.value && compFilterSelect.value !== 'all') params.set('completion_filter', compFilterSelect.value);
        if (filterUserInput && filterUserInput.value.trim()) params.set('filter_user', filterUserInput.value.trim());
        if (filterClanInput && filterClanInput.value.trim()) params.set('filter_clan', filterClanInput.value.trim());
        if (selectedTags.size > 0) params.set('tags', [...selectedTags].join(','));
        if (favsCheckbox && favsCheckbox.checked) {
            params.set('favorites', '1');
            if (!CFG.isLoggedIn) {
                const favs = [...getGuestFavorites()];
                if (favs.length > 0) params.set('favorite_ids', favs.join(','));
            }
        }
        return params;
    }

    function syncBrowserUrl() {
        const params = buildQueryParams(1);
        params.delete('page');
        params.delete('favorite_ids');
        const qs = params.toString();
        const nextUrl = window.location.pathname + (qs ? `?${qs}` : '');
        window.history.replaceState({}, '', nextUrl);
    }

    function renderBannerHtml(level) {
        const b = level.banner;
        if (!b || !b.has_banner) return '';

        const pos = esc(b.position || 'center');
        let layers = '';

        if (b.media_type === 'video' && b.animated_url) {
            if (b.static_url) {
                layers += `<img class="dll-banner-still" src="${esc(b.static_url)}" alt="" loading="lazy" style="--banner-pos:${pos}">`;
                layers += `<video class="dll-banner-animated" data-animated-src="${esc(b.animated_url)}" muted loop playsinline preload="none" style="--banner-pos:${pos}"></video>`;
            } else {
                layers += `<video class="dll-banner-animated is-standalone-video" src="${esc(b.animated_url)}#t=0.001" data-animated-src="${esc(b.animated_url)}" muted loop playsinline preload="metadata" style="--banner-pos:${pos}"></video>`;
            }
        } else if (b.is_animated && b.animated_url) {
            if (b.static_url) {
                layers += `<img class="dll-banner-still" src="${esc(b.static_url)}" alt="" loading="lazy" style="--banner-pos:${pos}">`;
            } else {
                layers += `<canvas class="dll-banner-still" data-freeze-src="${esc(b.animated_url)}" data-banner-pos="${pos}"></canvas>`;
            }
            layers += `<img class="dll-banner-animated" data-animated-src="${esc(b.animated_url)}" alt="" decoding="async" style="--banner-pos:${pos}">`;
        } else if (b.static_url) {
            layers += `<img class="dll-banner-still" src="${esc(b.static_url)}" alt="" loading="lazy" style="--banner-pos:${pos}">`;
        }

        return `<div class="dll-level-banner" aria-hidden="true">${layers}<div class="dll-banner-scrim"></div></div>`;
    }

    function renderCardHtml(level) {
        const guestFavs = getGuestFavorites();
        const isFav = CFG.isLoggedIn ? Boolean(level.is_favorite) : guestFavs.has(Number(level.id));
        const rank = Number(level.position);
        const topClass = rank === 1 ? 'is-top1' : (rank === 2 ? 'is-top2' : (rank === 3 ? 'is-top3' : ''));
        const hasAnim = Boolean(level.banner && level.banner.is_animated);
        const creators = Array.isArray(level.creators) && level.creators.length > 0
            ? level.creators.slice(0, 3).join(', ') + (level.creators.length > 3 ? ' +' : '')
            : (level.publisher || '');

        const tagsHtml = (level.tags || []).slice(0, 5).map((tag) =>
            `<span class="dll-level-tag">${esc(tag.name)}</span>`
        ).join('');

        const enjoyHtml = level.enjoyment_avg !== null && level.enjoyment_avg !== undefined
            ? `<span class="dll-enjoy-pill"><svg class="dll-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg> ${Number(level.enjoyment_avg).toFixed(1)}/10</span>`
            : '';

        const scoreFull = Number(level.score_full || 0).toFixed(2);
        const listPctHtml = level.score_list_percent !== null && level.score_list_percent !== undefined
            ? esc(t('list.list_pct_short', { pct: level.requirement, pts: Number(level.score_list_percent).toFixed(2) }))
            : esc(t('list.only_100'));

        const thumbHtml = level.thumbnail_url
            ? `<img src="${esc(level.thumbnail_url)}" alt="${esc(level.name)}" loading="lazy">`
            : `<div style="width:100%;height:100%;display:grid;place-items:center;color:var(--text-muted);font-weight:800;">#${rank}</div>`;

        return `
        <article class="dll-level-card ${hasAnim ? 'has-animated-banner' : ''}" data-banner-card data-level-id="${Number(level.id)}" data-rank="${rank}">
            <a class="dll-level-thumb" href="${esc(level.url)}" aria-label="${esc(level.name)}">
                <span class="dll-rank-pill ${topClass}">#${rank}</span>
                ${thumbHtml}
                <span class="dll-level-thumb-play" aria-hidden="true"><svg class="dll-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="6 4 20 12 6 20 6 4"/></svg></span>
            </a>
            <div class="dll-level-body">
                ${renderBannerHtml(level)}
                <div class="dll-level-main">
                    <div class="dll-level-heading">
                        <span class="dll-inline-rank">#${rank}</span>
                        <h2 class="dll-level-title"><a href="${esc(level.url)}">${esc(level.name)}</a></h2>
                        ${level.level_id ? `<button type="button" class="dll-copy-btn" data-copy-text="${esc(level.level_id)}" title="Copy ID">${esc(level.level_id)}</button>` : ''}
                    </div>
                    <div class="dll-level-sub">
                        ${creators ? `<span>${esc(t('list.by_creator', { creator: creators }))}</span>` : ''}
                        ${level.verifier ? `<span>${esc(t('list.verified_by', { verifier: level.verifier }))}</span>` : ''}
                        <span>${esc(t('list.victors_short', { count: Number(level.victor_count || 0) }))}</span>
                        ${enjoyHtml}
                    </div>
                    ${tagsHtml ? `<div class="dll-level-tags">${tagsHtml}</div>` : ''}
                </div>
                <div class="dll-level-aside">
                    <div>
                        <div class="dll-score-main">${esc(t('list.pts_short', { pts: scoreFull }))}</div>
                        <div class="dll-score-sub">${listPctHtml}</div>
                    </div>
                    <button
                        type="button"
                        class="dll-fav-btn ${isFav ? 'is-active' : ''}"
                        data-fav-toggle="${Number(level.id)}"
                        aria-label="${esc(isFav ? t('list.favorite_remove') : t('list.favorite_add'))}"
                        title="${esc(isFav ? t('list.favorite_remove') : t('list.favorite_add'))}"
                    ><svg class="dll-icon" width="16" height="16" viewBox="0 0 24 24" fill="${isFav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></button>
                </div>
            </div>
        </article>`;
    }

    function updateMetaUi() {
        if (countLabel) {
            countLabel.textContent = t('list.showing_count', { shown: shownCount, total: totalCount });
        }
        if (loadMoreWrap && loadMoreBtn) {
            loadMoreWrap.style.display = hasMore ? 'block' : 'none';
            loadMoreBtn.disabled = isLoading;
            loadMoreBtn.textContent = isLoading ? t('common.loading') : t('list.load_more');
        }
    }

    async function fetchLevels(page = 1, append = false) {
        if (isLoading || !container) return;
        const endpoint = CFG.endpoints && CFG.endpoints.levels;
        if (!endpoint) return;

        isLoading = true;
        updateMetaUi();

        try {
            const params = buildQueryParams(page);
            const resp = await fetch(`${endpoint}?${params.toString()}`, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await resp.json();
            if (!resp.ok || !data.ok) return;

            const items = Array.isArray(data.items) ? data.items : [];
            if (!append) {
                if (items.length === 0) {
                    container.innerHTML = `<div class="dll-card dll-empty-state"><h3>${esc(t('list.empty_title'))}</h3><p class="dll-muted">${esc(t('list.empty_filtered'))}</p></div>`;
                } else {
                    container.innerHTML = items.map(renderCardHtml).join('');
                }
                shownCount = items.length;
            } else {
                container.insertAdjacentHTML('beforeend', items.map(renderCardHtml).join(''));
                shownCount += items.length;
            }

            currentPage = Number(data.page || page);
            totalCount = Number(data.total || 0);
            hasMore = Boolean(data.has_more);

            if (window.DLLBanners) window.DLLBanners.init(container);
            syncGuestFavoriteButtons();
            if (!append) syncBrowserUrl();
        } catch {
            // Keep existing UI state on transient failure
        } finally {
            isLoading = false;
            updateMetaUi();
        }
    }

    function syncGuestFavoriteButtons() {
        const heartSvg = (filled) => `<svg class="dll-icon" width="16" height="16" viewBox="0 0 24 24" fill="${filled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;
        if (CFG.isLoggedIn || !container) return;
        const favs = getGuestFavorites();
        container.querySelectorAll('[data-fav-toggle]').forEach((btn) => {
            const id = Number(btn.getAttribute('data-fav-toggle'));
            const active = favs.has(id);
            btn.classList.toggle('is-active', active);
            btn.innerHTML = heartSvg(active);
        });
    }

    async function handleFavoriteClick(btn) {
        const heartSvg = (filled) => `<svg class="dll-icon" width="16" height="16" viewBox="0 0 24 24" fill="${filled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>`;
        const demonId = Number(btn.getAttribute('data-fav-toggle'));
        if (!demonId) return;

        if (!CFG.isLoggedIn) {
            const favs = getGuestFavorites();
            const willBeFav = !favs.has(demonId);
            if (willBeFav) favs.add(demonId); else favs.delete(demonId);
            saveGuestFavorites(favs);
            btn.classList.toggle('is-active', willBeFav);
            btn.innerHTML = heartSvg(willBeFav);
            if (favsCheckbox && favsCheckbox.checked) {
                fetchLevels(1, false);
            }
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
    }

    function goToRank() {
        if (!goRankInput) return;
        const rank = parseInt(goRankInput.value, 10);
        if (!Number.isFinite(rank) || rank < 1) return;
        const base = (CFG.endpoints && CFG.endpoints.levelBase) || '/demons';
        window.location.href = `${base}/${rank}${isDemo ? '?demo=1' : ''}`;
    }

    function init() {
        // Restore saved view mode (List / Grid 4x / Compact)
        try {
            const savedView = localStorage.getItem(VIEW_STORAGE_KEY);
            if (savedView) applyViewMode(savedView);
        } catch {}

        syncGuestFavoriteButtons();
        updateFilterBadge();
        updateMetaUi();

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => fetchLevels(1, false), 280);
            });
        }

        if (goRankBtn) goRankBtn.addEventListener('click', goToRank);
        if (goRankInput) {
            goRankInput.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter') {
                    ev.preventDefault();
                    goToRank();
                }
            });
        }

        if (tierSelect) tierSelect.addEventListener('change', () => fetchLevels(1, false));
        if (sortSelect) sortSelect.addEventListener('change', () => fetchLevels(1, false));
        if (viewSelect) viewSelect.addEventListener('change', () => applyViewMode(viewSelect.value));

        if (filterToggleBtn && filterPanel) {
            filterToggleBtn.addEventListener('click', () => {
                const open = !filterPanel.classList.contains('is-open');
                filterPanel.classList.toggle('is-open', open);
                filterToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        document.querySelectorAll('[data-tag-filter]').forEach((chip) => {
            const slug = chip.getAttribute('data-tag-filter');
            if (slug && selectedTags.has(slug)) chip.classList.add('is-selected');
            chip.addEventListener('click', () => {
                if (!slug) return;
                if (selectedTags.has(slug)) {
                    selectedTags.delete(slug);
                    chip.classList.remove('is-selected');
                } else {
                    selectedTags.add(slug);
                    chip.classList.add('is-selected');
                }
                updateFilterBadge();
            });
        });

        if (applyFiltersBtn) {
            applyFiltersBtn.addEventListener('click', () => {
                updateFilterBadge();
                if (filterPanel) filterPanel.classList.remove('is-open');
                fetchLevels(1, false);
            });
        }

        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                if (tierSelect) tierSelect.value = 'all';
                if (sortSelect) sortSelect.value = 'rank_asc';
                if (creatorInput) creatorInput.value = '';
                if (verifierInput) verifierInput.value = '';
                if (victorsMinInput) victorsMinInput.value = '';
                if (victorsMaxInput) victorsMaxInput.value = '';
                if (rankMinInput) rankMinInput.value = '';
                if (rankMaxInput) rankMaxInput.value = '';
                if (compFilterSelect) compFilterSelect.value = 'all';
                if (filterUserInput) filterUserInput.value = '';
                if (filterClanInput) filterClanInput.value = '';
                if (favsCheckbox) favsCheckbox.checked = false;
                selectedTags.clear();
                document.querySelectorAll('[data-tag-filter].is-selected').forEach((c) => c.classList.remove('is-selected'));
                updateFilterBadge();
                fetchLevels(1, false);
            });
        }

        if (loadMoreBtn) {
            loadMoreBtn.addEventListener('click', () => fetchLevels(currentPage + 1, true));
        }

        if (container) {
            container.addEventListener('click', (ev) => {
                const favBtn = ev.target.closest('[data-fav-toggle]');
                if (favBtn) {
                    ev.preventDefault();
                    handleFavoriteClick(favBtn);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
