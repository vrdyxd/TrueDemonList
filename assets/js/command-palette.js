/**
 * True DemonList — Global Command Palette (Ctrl+K / Cmd+K),
 * 1-Click Copy ID, and Toast Notification Manager (items 5.2 & 5.3).
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};

    function esc(v) {
        return String(v ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function t(key, fallback) {
        return typeof window.__ === 'function' ? window.__(key) : (fallback || key);
    }

    // 1. Global Toast Stack
    function showToast(message, type = 'info') {
        let stack = document.getElementById('dll-toast-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'dll-toast-stack';
            stack.className = 'dll-toast-stack';
            document.body.appendChild(stack);
        }
        const toast = document.createElement('div');
        toast.className = `dll-toast is-${type}`;
        toast.textContent = String(message || '');
        stack.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('is-leaving');
            setTimeout(() => toast.remove(), 220);
        }, 2600);
    }
    window.DLLToast = showToast;

    // 2. 1-Click Copy Text Buttons ([data-copy-text])
    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-copy-text]');
        if (!btn) return;
        ev.preventDefault();
        ev.stopPropagation();
        const text = btn.getAttribute('data-copy-text') || '';
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        const label = btn.getAttribute('data-copy-msg') || t('common.copied', 'Copied!');
        showToast(`${label} (${text})`, 'success');
    });

    // 3. Global Command Palette (Ctrl+K / Cmd+K)
    function initPalette() {
        const modal = document.getElementById('dll-cmd-modal');
        const input = document.getElementById('dll-cmd-input');
        const resultsEl = document.getElementById('dll-cmd-results');
        if (!modal || !input || !resultsEl) return;

        let debounceTimer = null;
        let selectedIdx = 0;

        function open() {
            modal.classList.add('is-open');
            input.value = '';
            input.focus();
            runSearch('');
        }

        function close() {
            modal.classList.remove('is-open');
        }

        function renderResults(groups) {
            selectedIdx = 0;
            if (!groups || groups.length === 0) {
                resultsEl.innerHTML = `<div class="dll-cmd-empty">${esc(t('common.no_results', 'No matches found.'))}</div>`;
                return;
            }
            resultsEl.innerHTML = groups.map((g) => `
                <div class="dll-cmd-group">
                    <div class="dll-cmd-group-title">${esc(g.label)}</div>
                    ${g.items.map((it) => `
                        <a class="dll-cmd-item" href="${esc(it.url)}">
                            <span class="dll-cmd-item-main">${esc(it.title)}</span>
                            ${it.meta ? `<span class="dll-cmd-item-meta">${esc(it.meta)}</span>` : ''}
                        </a>
                    `).join('')}
                </div>
            `).join('');
            highlight(0);
        }

        function highlight(idx) {
            const links = resultsEl.querySelectorAll('.dll-cmd-item');
            if (links.length === 0) return;
            selectedIdx = ((idx % links.length) + links.length) % links.length;
            links.forEach((el, i) => el.classList.toggle('is-selected', i === selectedIdx));
            links[selectedIdx].scrollIntoView({ block: 'nearest' });
        }

        async function runSearch(q) {
            const endpoint = (CFG.endpoints && CFG.endpoints.search) || `${CFG.basePath || ''}/api/search`;
            const params = new URLSearchParams();
            if (q) params.set('q', q);
            if (CFG.isDemo) params.set('demo', '1');
            try {
                const resp = await fetch(`${endpoint}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await resp.json();
                if (resp.ok && data.ok) {
                    renderResults(data.groups || []);
                }
            } catch {}
        }

        document.querySelectorAll('[data-open-cmd-palette]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                open();
            });
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal || e.target.closest('[data-close-cmd-palette]')) {
                close();
            }
        });

        input.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => runSearch(input.value.trim()), 160);
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlight(selectedIdx + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlight(selectedIdx - 1);
            } else if (e.key === 'Enter') {
                const sel = resultsEl.querySelector('.dll-cmd-item.is-selected');
                if (sel) {
                    e.preventDefault();
                    window.location.href = sel.getAttribute('href');
                }
            } else if (e.key === 'Escape') {
                close();
            }
        });

        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (modal.classList.contains('is-open')) close();
                else open();
            } else if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                close();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPalette);
    } else {
        initPalette();
    }
})();
