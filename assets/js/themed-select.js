/**
 * True DemonList — Theme & Font-Aware Custom Select Dropdown (.dll-tselect)
 * Automatically upgrades native <select class="dll-select"> elements so the popup menu
 * inherits the active site theme, glass surface, accent color, and custom uploaded font.
 * Stays 100% synced with the underlying <select> (forms, .value, change events, dynamic options).
 */
(() => {
    const ENHANCED_ATTR = 'data-tselect-ready';
    let openInstance = null;

    function closeCurrent() {
        if (!openInstance) return;
        openInstance.wrap.classList.remove('is-open');
        openInstance.trigger.setAttribute('aria-expanded', 'false');
        openInstance = null;
    }

    function enhanceSelect(select) {
        if (!(select instanceof HTMLSelectElement)) return;
        if (select.hasAttribute(ENHANCED_ATTR) || select.multiple || select.size > 1) return;
        if (select.dataset.nativeSelect === '1') return;
        select.setAttribute(ENHANCED_ATTR, '1');

        const wrap = document.createElement('div');
        wrap.className = 'dll-tselect';
        if (select.classList.contains('dll-toolbar-select')) {
            wrap.classList.add('dll-tselect-compact');
        }
        if (select.style.width) {
            wrap.style.width = select.style.width;
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'dll-tselect-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        const labelSpan = document.createElement('span');
        labelSpan.className = 'dll-tselect-label';

        const caret = document.createElement('span');
        caret.className = 'dll-tselect-caret';
        caret.setAttribute('aria-hidden', 'true');
        caret.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';

        trigger.appendChild(labelSpan);
        trigger.appendChild(caret);

        const menu = document.createElement('div');
        menu.className = 'dll-tselect-menu';
        menu.setAttribute('role', 'listbox');

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        wrap.appendChild(trigger);
        wrap.appendChild(menu);
        select.classList.add('dll-tselect-native');
        select.tabIndex = -1;

        function syncDisplay() {
            const opt = select.options[select.selectedIndex];
            labelSpan.textContent = opt ? opt.textContent.trim() : '—';
            trigger.disabled = select.disabled;
            menu.querySelectorAll('.dll-tselect-opt').forEach((btn) => {
                const isSel = btn.dataset.val === select.value;
                btn.classList.toggle('is-selected', isSel);
                btn.setAttribute('aria-selected', isSel ? 'true' : 'false');
            });
        }

        function rebuildOptions() {
            menu.innerHTML = '';
            const opts = Array.from(select.options);
            const useSearch = opts.length > 14;
            let listHost = menu;

            if (useSearch) {
                const searchBox = document.createElement('input');
                searchBox.type = 'search';
                searchBox.className = 'dll-input dll-tselect-search';
                searchBox.placeholder = '...';
                searchBox.addEventListener('click', (e) => e.stopPropagation());
                searchBox.addEventListener('input', () => {
                    const q = searchBox.value.trim().toLowerCase();
                    listHost.querySelectorAll('.dll-tselect-opt').forEach((b) => {
                        b.style.display = (!q || b.textContent.toLowerCase().includes(q)) ? '' : 'none';
                    });
                });
                menu.appendChild(searchBox);
                listHost = document.createElement('div');
                listHost.className = 'dll-tselect-list';
                menu.appendChild(listHost);
            }

            opts.forEach((opt) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dll-tselect-opt';
                btn.setAttribute('role', 'option');
                btn.dataset.val = opt.value;
                btn.textContent = opt.textContent.trim();
                if (opt.disabled) btn.disabled = true;
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (opt.disabled) return;
                    if (select.value !== opt.value) {
                        select.value = opt.value;
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    syncDisplay();
                    closeCurrent();
                    trigger.focus();
                });
                listHost.appendChild(btn);
            });
            syncDisplay();
        }

        const instance = { wrap, trigger, menu, select };

        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            if (select.disabled) return;
            const wasOpen = openInstance === instance;
            closeCurrent();
            if (!wasOpen) {
                // Flip upward if near bottom of viewport
                const rect = trigger.getBoundingClientRect();
                const spaceBelow = window.innerHeight - rect.bottom;
                wrap.classList.toggle('is-dropup', spaceBelow < 240 && rect.top > spaceBelow);
                wrap.classList.add('is-open');
                trigger.setAttribute('aria-expanded', 'true');
                openInstance = instance;
                const sInput = menu.querySelector('.dll-tselect-search');
                if (sInput) {
                    sInput.value = '';
                    sInput.dispatchEvent(new Event('input'));
                    setTimeout(() => sInput.focus(), 10);
                }
                const selEl = menu.querySelector('.dll-tselect-opt.is-selected');
                if (selEl) selEl.scrollIntoView({ block: 'nearest' });
            }
        });

        trigger.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeCurrent();
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                const dir = e.key === 'ArrowDown' ? 1 : -1;
                const next = Math.max(0, Math.min(select.options.length - 1, select.selectedIndex + dir));
                if (next !== select.selectedIndex && !select.options[next].disabled) {
                    select.selectedIndex = next;
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    syncDisplay();
                }
            }
        });

        select.addEventListener('change', syncDisplay);

        // React automatically when JS dynamically repopulates <option>s (e.g. country -> subdivisions)
        const mo = new MutationObserver(() => rebuildOptions());
        mo.observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });

        // Also link associated <label for="..."> to trigger
        if (select.id) {
            const lbl = document.querySelector(`label[for="${CSS.escape(select.id)}"]`);
            if (lbl) {
                lbl.addEventListener('click', (e) => {
                    e.preventDefault();
                    trigger.click();
                });
            }
        }

        rebuildOptions();
    }

    function scanAll() {
        document.querySelectorAll('select.dll-select').forEach(enhanceSelect);
    }

    document.addEventListener('click', (e) => {
        if (openInstance && !openInstance.wrap.contains(e.target)) {
            closeCurrent();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeCurrent();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scanAll);
    } else {
        scanAll();
    }
    window.DLLRefreshSelects = scanAll;
})();
