/**
 * True DemonList — Lazy AJAX In-App Notifications Bell Controller
 * Fetches notifications only when the user opens the bell dropdown (InfinityFree friendly).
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

    function t(key, fallback) {
        return (window.DLL_I18N && window.DLL_I18N[key]) || fallback || key;
    }

    function initBell() {
        const trigger = document.getElementById('dll-notif-trigger');
        const listEl = document.getElementById('dll-notif-dropdown-list');
        const badgeEl = document.getElementById('dll-notif-badge');
        const markAllBtn = document.getElementById('dll-notif-mark-all');
        if (!trigger || !listEl || !CFG.isLoggedIn) return;

        let loaded = false;

        function setBadge(count) {
            if (!badgeEl) return;
            const n = Math.max(0, Number(count || 0));
            badgeEl.textContent = n > 99 ? '99+' : String(n);
            badgeEl.style.display = n > 0 ? 'inline-flex' : 'none';
        }

        async function loadFeed() {
            listEl.innerHTML = `<div class="dll-notif-empty">${esc(t('common.loading', 'Loading...'))}</div>`;
            try {
                const resp = await fetch(`${CFG.basePath || ''}/api/notifications`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await resp.json();
                if (!resp.ok || !data.ok) return;

                setBadge(data.unread_count);
                const items = Array.isArray(data.items) ? data.items : [];
                if (items.length === 0) {
                    listEl.innerHTML = `<div class="dll-notif-empty">${esc(t('notifications.empty', 'No notifications yet.'))}</div>`;
                    return;
                }

                listEl.innerHTML = items.map((n) => {
                    const unread = Number(n.is_read) === 0;
                    const href = n.link_url
                        ? (n.link_url.startsWith('http') || n.link_url.startsWith('/') ? n.link_url : `${CFG.basePath || ''}/${n.link_url}`)
                        : `${CFG.basePath || ''}/notifications`;
                    return `
                        <a class="dll-dropdown-item" href="${esc(href)}" data-notif-id="${Number(n.id)}" style="${unread ? 'border-left:3px solid var(--accent);background:var(--accent-soft);' : ''}">
                            <div style="min-width:0;">
                                <div style="font-size:0.83rem;font-weight:700;white-space:normal;">${esc(n.title)}</div>
                                ${n.body ? `<div class="dll-muted" style="font-size:0.75rem;white-space:normal;">${esc(n.body)}</div>` : ''}
                            </div>
                        </a>`;
                }).join('');

                listEl.querySelectorAll('[data-notif-id]').forEach((a) => {
                    a.addEventListener('click', () => {
                        const id = Number(a.getAttribute('data-notif-id'));
                        if (!id) return;
                        fetch(`${CFG.basePath || ''}/api/notifications/read`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-Token': CFG.csrfToken || '',
                            },
                            body: JSON.stringify({ id }),
                            keepalive: true,
                        }).catch(() => {});
                    });
                });
            } catch {
                listEl.innerHTML = `<div class="dll-notif-empty">${esc(t('notifications.empty', 'No notifications yet.'))}</div>`;
            }
        }

        trigger.addEventListener('click', () => {
            if (!loaded) {
                loaded = true;
                loadFeed();
            }
        });

        if (markAllBtn) {
            markAllBtn.addEventListener('click', async (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                try {
                    const resp = await fetch(`${CFG.basePath || ''}/api/notifications/read-all`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-Token': CFG.csrfToken || '',
                        },
                        body: '{}',
                    });
                    if (resp.ok) {
                        setBadge(0);
                        loaded = false;
                        loadFeed();
                    }
                } catch {}
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBell);
    } else {
        initBell();
    }
})();
