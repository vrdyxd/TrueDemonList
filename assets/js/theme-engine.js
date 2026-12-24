/**
 * True DemonList — Theme, Custom Font & Local Animated Background Engine
 *
 * Persistence:
 *  - Active preset & background -> Cookies (prevents SSR FOUC)
 *  - Custom colors, Google font, media URL & opacity -> localStorage
 *  - Local uploaded font (.ttf/.otf/.woff/.woff2) & local video/GIF background -> IndexedDB (no 5MB limit!)
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};
    const STORAGE_CUSTOM_KEY = 'dll_custom_theme_v2';
    const STORAGE_VIDEO_KEY = 'dll_video_bg_url_v2';
    const STORAGE_OPACITY_KEY = 'dll_bg_media_opacity_v1';
    const STORAGE_GFONT_KEY = 'dll_custom_google_font_v1';
    const COOKIE_THEME = 'dll_theme';
    const COOKIE_BG = 'dll_bg';
    const COOKIE_FONT = 'dll_font';
    const IDB_NAME = 'dll_local_media_v1';
    const IDB_STORE = 'blobs';

    const CUSTOM_VAR_KEYS = [
        { field: 'accent', cssVar: '--accent', fallback: '#6366f1' },
        { field: 'bg', cssVar: '--bg', fallback: '#0b0f1a' },
        { field: 'card_bg', cssVar: '--card-bg', fallback: '#131b2e' },
        { field: 'text', cssVar: '--text', fallback: '#f1f5f9' },
        { field: 'header_bg', cssVar: '--header-bg', fallback: '#0e1424' },
    ];

    const root = document.documentElement;
    const hexRegex = /^#[0-9a-f]{6}$/i;

    let canvasRafId = null;
    let activeCanvasMode = null;
    let activeMediaObjectUrl = null;

    function t(key, fallback) {
        return (window.DLL_I18N && window.DLL_I18N[key]) || fallback || key;
    }

    function setCookie(name, value, days = 365) {
        const path = CFG.basePath && CFG.basePath !== '' ? CFG.basePath : '/';
        const maxAge = days * 86400;
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${name}=${encodeURIComponent(value)}; Max-Age=${maxAge}; Path=${path}; SameSite=Lax${secure}`;
    }

    /* ── IndexedDB Local Storage for Fonts & Video/GIF Backgrounds ─────────── */
    function openMediaDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) {
                reject(new Error('IndexedDB unavailable'));
                return;
            }
            const req = indexedDB.open(IDB_NAME, 1);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(IDB_STORE)) {
                    db.createObjectStore(IDB_STORE);
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function idbPut(key, value) {
        const db = await openMediaDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(IDB_STORE, 'readwrite');
            tx.objectStore(IDB_STORE).put(value, key);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function idbGet(key) {
        try {
            const db = await openMediaDb();
            return await new Promise((resolve, reject) => {
                const tx = db.transaction(IDB_STORE, 'readonly');
                const req = tx.objectStore(IDB_STORE).get(key);
                req.onsuccess = () => resolve(req.result || null);
                req.onerror = () => reject(req.error);
            });
        } catch {
            return null;
        }
    }

    async function idbDelete(key) {
        try {
            const db = await openMediaDb();
            await new Promise((resolve, reject) => {
                const tx = db.transaction(IDB_STORE, 'readwrite');
                tx.objectStore(IDB_STORE).delete(key);
                tx.oncomplete = () => resolve();
                tx.onerror = () => reject(tx.error);
            });
        } catch {}
    }

    /* ── Fonts (Presets + Custom Google Font + Local Uploaded Font) ────────── */
    function updateCustomFontStatus(label) {
        const box = document.getElementById('dll-custom-font-status');
        const nameEl = document.getElementById('dll-custom-font-name');
        if (!box || !nameEl) return;
        if (label) {
            nameEl.textContent = label;
            box.style.display = 'flex';
        } else {
            nameEl.textContent = '';
            box.style.display = 'none';
        }
    }

    function applyGoogleFontByName(fontName) {
        const clean = String(fontName || '').replace(/[^a-zA-Z0-9 \-]/g, '').trim();
        if (!clean) return false;
        let link = document.getElementById('dll-custom-google-font-link');
        if (!link) {
            link = document.createElement('link');
            link.id = 'dll-custom-google-font-link';
            link.rel = 'stylesheet';
            document.head.appendChild(link);
        }
        link.href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(clean).replace(/%20/g, '+') + ':wght@400;600;700;800&display=swap';
        root.style.setProperty('--font-sans', `'${clean}', system-ui, sans-serif`);
        try { localStorage.setItem(STORAGE_GFONT_KEY, clean); } catch {}
        updateCustomFontStatus('Google Font: ' + clean);
        return true;
    }

    async function applyLocalFontRecord(rec) {
        if (!rec || !rec.buffer || !('FontFace' in window)) return false;
        try {
            const face = new FontFace('DLLCustomUserFont', rec.buffer);
            await face.load();
            document.fonts.add(face);
            root.style.setProperty('--font-sans', "'DLLCustomUserFont', system-ui, -apple-system, sans-serif");
            updateCustomFontStatus(rec.name || 'Custom Font');
            return true;
        } catch {
            return false;
        }
    }

    async function restoreCustomFont() {
        const localRec = await idbGet('custom_font');
        if (localRec && await applyLocalFontRecord(localRec)) {
            return true;
        }
        let gFont = '';
        try { gFont = localStorage.getItem(STORAGE_GFONT_KEY) || ''; } catch {}
        if (gFont) {
            const inp = document.getElementById('dll-custom-google-font');
            if (inp) inp.value = gFont;
            return applyGoogleFontByName(gFont);
        }
        updateCustomFontStatus('');
        return false;
    }

    async function clearCustomFont() {
        await idbDelete('custom_font');
        try { localStorage.removeItem(STORAGE_GFONT_KEY); } catch {}
        const inp = document.getElementById('dll-custom-google-font');
        if (inp) inp.value = '';
        updateCustomFontStatus('');
        setFont(root.dataset.font || CFG.activeFont || 'inter', false);
    }

    function setFont(fontKey, clearCustom = true) {
        if (clearCustom) {
            idbDelete('custom_font');
            try { localStorage.removeItem(STORAGE_GFONT_KEY); } catch {}
            updateCustomFontStatus('');
        }
        const fonts = CFG.fonts || {};
        const key = fonts[fontKey] ? fontKey : 'inter';
        const info = fonts[key];
        root.dataset.font = key;
        if (info && info.stack) {
            root.style.setProperty('--font-sans', info.stack);
        }
        if (info && info.google) {
            let link = document.getElementById('dll-google-font');
            if (!link) {
                link = document.createElement('link');
                link.id = 'dll-google-font';
                link.rel = 'stylesheet';
                document.head.appendChild(link);
            }
            if (link.href !== info.google) {
                link.href = info.google;
            }
        }
        setCookie(COOKIE_FONT, key);
        const sel = document.getElementById('dll-font-select');
        if (sel && sel.value !== key) sel.value = key;
    }

    /* ── Custom Color Tokens ───────────────────────────────────────────────── */
    function readCustomTheme() {
        try {
            const raw = localStorage.getItem(STORAGE_CUSTOM_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch {
            return null;
        }
    }

    function saveCustomTheme(colors) {
        try {
            localStorage.setItem(STORAGE_CUSTOM_KEY, JSON.stringify(colors));
        } catch {}
    }

    function normalizeHex(value, fallback) {
        if (typeof value !== 'string') return fallback;
        const trimmed = value.trim().toLowerCase();
        if (hexRegex.test(trimmed)) return trimmed;
        return fallback;
    }

    function clearInlineCustomVars() {
        for (const item of CUSTOM_VAR_KEYS) {
            root.style.removeProperty(item.cssVar);
        }
    }

    function applyCustomVars(colors) {
        for (const item of CUSTOM_VAR_KEYS) {
            const val = normalizeHex(colors[item.field], item.fallback);
            root.style.setProperty(item.cssVar, val);
        }
    }

    function rgbToHex(color) {
        if (!color) return null;
        if (hexRegex.test(color)) return color.toLowerCase();
        const match = color.match(/^rgba?\((\d+),\s*(\d+),\s*(\d+)/i);
        if (!match) return null;
        const toHex = (n) => Math.max(0, Math.min(255, Number(n))).toString(16).padStart(2, '0');
        return `#${toHex(match[1])}${toHex(match[2])}${toHex(match[3])}`;
    }

    function readComputedPalette() {
        const styles = getComputedStyle(root);
        const palette = {};
        for (const item of CUSTOM_VAR_KEYS) {
            const raw = styles.getPropertyValue(item.cssVar).trim();
            palette[item.field] = rgbToHex(raw) || item.fallback;
        }
        return palette;
    }

    function setTheme(themeName, customColors = null) {
        const valid = ['dark', 'light', 'synthwave', 'cat', 'winter', 'halloween', 'neon22', 'custom'];
        const next = valid.includes(themeName) ? themeName : 'dark';

        if (next === 'custom') {
            const colors = customColors || readCustomTheme() || readComputedPalette();
            root.dataset.theme = 'custom';
            applyCustomVars(colors);
            saveCustomTheme(colors);
        } else {
            clearInlineCustomVars();
            root.dataset.theme = next;
        }

        setCookie(COOKIE_THEME, next);
        syncDrawerControls();
    }

    /* ── Local Animated Video / GIF / Image Background ─────────────────────── */
    function applyMediaOpacity(pct) {
        const clamped = Math.max(10, Math.min(90, Number(pct) || 38));
        root.style.setProperty('--bg-media-opacity', String(clamped / 100));
        const slider = document.getElementById('dll-bg-opacity');
        const label = document.getElementById('dll-bg-opacity-val');
        if (slider) slider.value = String(clamped);
        if (label) label.textContent = `${clamped}%`;
        try { localStorage.setItem(STORAGE_OPACITY_KEY, String(clamped)); } catch {}
    }

    function updateLocalBgStatus(label) {
        const box = document.getElementById('dll-bg-local-status');
        const nameEl = document.getElementById('dll-bg-local-name');
        if (!box || !nameEl) return;
        if (label) {
            nameEl.textContent = label;
            box.style.display = 'flex';
        } else {
            nameEl.textContent = '';
            box.style.display = 'none';
        }
    }

    function clearMediaElements() {
        const videoEl = document.getElementById('dll-bg-video');
        const imgEl = document.getElementById('dll-bg-image');
        if (videoEl) {
            videoEl.classList.remove('is-active');
            videoEl.pause();
            videoEl.removeAttribute('src');
            videoEl.load();
        }
        if (imgEl) {
            imgEl.classList.remove('is-active');
            imgEl.removeAttribute('src');
        }
        if (activeMediaObjectUrl) {
            URL.revokeObjectURL(activeMediaObjectUrl);
            activeMediaObjectUrl = null;
        }
    }

    async function syncVideoSource() {
        const videoEl = document.getElementById('dll-bg-video');
        const imgEl = document.getElementById('dll-bg-image');
        if (!videoEl && !imgEl) return;

        let savedOp = 38;
        try { savedOp = Number(localStorage.getItem(STORAGE_OPACITY_KEY) || 38); } catch {}
        applyMediaOpacity(savedOp);

        clearMediaElements();

        // 1. Prefer locally uploaded file from IndexedDB (video or animated GIF/WebP/image)
        const localRec = await idbGet('bg_media');
        if (localRec && localRec.blob) {
            activeMediaObjectUrl = URL.createObjectURL(localRec.blob);
            const mime = String(localRec.type || localRec.blob.type || '');
            updateLocalBgStatus(localRec.name || 'Local media');
            if (mime.startsWith('image/') && imgEl) {
                imgEl.src = activeMediaObjectUrl;
                imgEl.classList.add('is-active');
                return;
            }
            if (videoEl) {
                videoEl.src = activeMediaObjectUrl;
                videoEl.classList.add('is-active');
                videoEl.play().catch(() => {});
                return;
            }
        }
        updateLocalBgStatus('');

        // 2. Fallback to external HTTPS URL (video or GIF/WebP)
        let url = '';
        try {
            url = localStorage.getItem(STORAGE_VIDEO_KEY) || CFG.defaultVideoUrl || '';
        } catch {
            url = CFG.defaultVideoUrl || '';
        }
        if (url && /^https:\/\//i.test(url)) {
            if (/\.(gif|webp|png|jpe?g)(\?.*)?$/i.test(url) && imgEl) {
                imgEl.src = url;
                imgEl.classList.add('is-active');
            } else if (videoEl) {
                videoEl.src = url;
                videoEl.classList.add('is-active');
                videoEl.play().catch(() => {});
            }
        }
    }

    function setBackground(bgName) {
        const valid = CFG.backgrounds || ['none', 'particles', 'gradient-mesh', 'gd-grid', 'video', 'parallax-stars'];
        const next = valid.includes(bgName) ? bgName : 'gd-grid';

        root.dataset.bg = next;
        setCookie(COOKIE_BG, next);
        syncBackgroundEngine(next);
        syncDrawerControls();
    }

    function stopCanvasEngine() {
        if (canvasRafId !== null) {
            cancelAnimationFrame(canvasRafId);
            canvasRafId = null;
        }
        activeCanvasMode = null;
    }

    function syncBackgroundEngine(mode) {
        stopCanvasEngine();
        const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (mode === 'video') {
            syncVideoSource();
            return;
        }

        clearMediaElements();

        if (mode !== 'particles' && mode !== 'parallax-stars' && mode !== 'snow') {
            return;
        }

        const canvas = document.getElementById('dll-bg-canvas');
        if (!canvas || !canvas.getContext) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;

        activeCanvasMode = mode;
        const maxCount = mode === 'snow' ? 64 : Math.max(16, Number(CFG.particlesMaxCount || 36));
        let width = 0;
        let height = 0;
        let pointerX = 0;
        let pointerY = 0;

        function resize() {
            const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
            width = window.innerWidth;
            height = window.innerHeight;
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }

        resize();
        window.addEventListener('resize', resize, { passive: true });

        if (mode === 'parallax-stars') {
            window.addEventListener('mousemove', (ev) => {
                pointerX = (ev.clientX / Math.max(1, width) - 0.5) * 24;
                pointerY = (ev.clientY / Math.max(1, height) - 0.5) * 24;
            }, { passive: true });
        }

        const items = Array.from({ length: maxCount }, () => {
            if (mode === 'snow') {
                return {
                    x: Math.random() * width,
                    y: Math.random() * height,
                    r: 1.2 + Math.random() * 2.8,
                    vy: 0.55 + Math.random() * 1.15,
                    vx: (Math.random() - 0.5) * 0.45,
                    phase: Math.random() * Math.PI * 2,
                    alpha: 0.35 + Math.random() * 0.55,
                };
            }
            if (mode === 'parallax-stars') {
                const depth = 0.25 + Math.random() * 0.85;
                return {
                    x: Math.random() * width,
                    y: Math.random() * height,
                    r: 0.7 + depth * 1.6,
                    depth,
                    vy: (0.06 + depth * 0.22),
                    alpha: 0.35 + depth * 0.65,
                };
            }
            return {
                x: Math.random() * width,
                y: Math.random() * height,
                vx: (Math.random() - 0.5) * 0.55,
                vy: (Math.random() - 0.5) * 0.55,
                r: 1.5 + Math.random() * 2.2,
            };
        });

        let lastFrame = 0;
        const minFrameInterval = CFG.infinityFreeMode ? 33 : 16;

        function draw(now) {
            if (activeCanvasMode !== mode) return;
            canvasRafId = requestAnimationFrame(draw);

            if (document.hidden || (now - lastFrame) < minFrameInterval) return;
            lastFrame = now;

            ctx.clearRect(0, 0, width, height);
            const accent = getComputedStyle(root).getPropertyValue('--accent').trim() || '#6366f1';

            if (mode === 'snow') {
                ctx.fillStyle = '#e0f2fe';
                for (const s of items) {
                    if (!reducedMotion) {
                        s.phase += 0.018;
                        s.y += s.vy;
                        s.x += s.vx + Math.sin(s.phase) * 0.35;
                        if (s.y > height + 8) { s.y = -8; s.x = Math.random() * width; }
                        if (s.x < -8) s.x = width + 8;
                        if (s.x > width + 8) s.x = -8;
                    }
                    ctx.globalAlpha = s.alpha;
                    ctx.beginPath();
                    ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.globalAlpha = 1;
                return;
            }

            if (mode === 'parallax-stars') {
                const scrollOffset = (window.scrollY || 0) * 0.08;
                ctx.fillStyle = accent;
                for (const s of items) {
                    if (!reducedMotion) {
                        s.y += s.vy;
                        if (s.y > height + 10) {
                            s.y = -10;
                            s.x = Math.random() * width;
                        }
                    }
                    const px = (s.x + pointerX * s.depth + width) % width;
                    const py = (s.y + pointerY * s.depth - scrollOffset * s.depth + height * 10) % height;
                    ctx.globalAlpha = s.alpha;
                    ctx.beginPath();
                    ctx.arc(px, py, s.r, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.globalAlpha = 1;
                return;
            }

            ctx.fillStyle = accent;
            ctx.strokeStyle = accent;
            for (let i = 0; i < items.length; i++) {
                const p = items[i];
                if (!reducedMotion) {
                    p.x += p.vx;
                    p.y += p.vy;
                    if (p.x < 0 || p.x > width) p.vx *= -1;
                    if (p.y < 0 || p.y > height) p.vy *= -1;
                }
                ctx.globalAlpha = 0.65;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fill();

                for (let j = i + 1; j < items.length; j++) {
                    const q = items[j];
                    const dx = p.x - q.x;
                    const dy = p.y - q.y;
                    const distSq = dx * dx + dy * dy;
                    if (distSq < 15000) {
                        ctx.globalAlpha = (1 - Math.sqrt(distSq) / 122) * 0.22;
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(p.x, p.y);
                        ctx.lineTo(q.x, q.y);
                        ctx.stroke();
                    }
                }
            }
            ctx.globalAlpha = 1;
        }

        canvasRafId = requestAnimationFrame(draw);
    }

    function syncDrawerControls() {
        const activeTheme = root.dataset.theme || 'dark';
        const activeBg = root.dataset.bg || 'gd-grid';

        document.querySelectorAll('[data-theme-pick]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-theme-pick') === activeTheme);
        });

        document.querySelectorAll('[data-bg-pick]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.getAttribute('data-bg-pick') === activeBg);
        });

        const palette = activeTheme === 'custom'
            ? (readCustomTheme() || readComputedPalette())
            : readComputedPalette();

        for (const item of CUSTOM_VAR_KEYS) {
            const colorInput = document.querySelector(`[data-custom-color="${item.field}"]`);
            const hexInput = document.querySelector(`[data-custom-hex="${item.field}"]`);
            const val = normalizeHex(palette[item.field], item.fallback);
            if (colorInput) colorInput.value = val;
            if (hexInput) hexInput.value = val;
        }

        const videoBox = document.getElementById('dll-video-url-group');
        if (videoBox) {
            videoBox.style.display = activeBg === 'video' ? 'grid' : 'none';
        }
    }

    function collectCustomInputs() {
        const result = {};
        for (const item of CUSTOM_VAR_KEYS) {
            const colorInput = document.querySelector(`[data-custom-color="${item.field}"]`);
            result[item.field] = normalizeHex(colorInput ? colorInput.value : null, item.fallback);
        }
        return result;
    }

    async function publishCustomTheme() {
        const btn = document.getElementById('dll-publish-theme-btn');
        const outBox = document.getElementById('dll-share-output');
        const outMsg = document.getElementById('dll-share-message');
        const outInput = document.getElementById('dll-share-url');
        const nameInput = document.getElementById('dll-custom-theme-name');

        const colors = collectCustomInputs();
        setTheme('custom', colors);

        const endpoint = CFG.endpoints && CFG.endpoints.publishTheme;
        if (!endpoint) return;

        let videoUrl = '';
        let customGFont = '';
        try {
            videoUrl = localStorage.getItem(STORAGE_VIDEO_KEY) || CFG.defaultVideoUrl || '';
            customGFont = localStorage.getItem(STORAGE_GFONT_KEY) || '';
        } catch {}
        const videoInputEl = document.getElementById('dll-video-bg-url');
        if (videoInputEl && videoInputEl.value.trim()) videoUrl = videoInputEl.value.trim();
        const gFontEl = document.getElementById('dll-custom-google-font');
        if (gFontEl && gFontEl.value.trim()) customGFont = gFontEl.value.trim();

        if (btn) btn.disabled = true;
        try {
            const resp = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': CFG.csrfToken || '',
                },
                body: JSON.stringify({
                    name: nameInput ? nameInput.value.trim() : 'Custom Theme',
                    base_preset: 'dark',
                    background: root.dataset.bg || 'gd-grid',
                    font: root.dataset.font || 'inter',
                    video_bg_url: videoUrl,
                    custom_google_font: customGFont,
                    ...colors,
                }),
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                if (outMsg) outMsg.textContent = data.error || t('theme.publish_error', 'Publish failed');
                if (outBox) outBox.classList.add('is-visible');
                return;
            }

            if (outMsg) {
                outMsg.textContent = data.persisted
                    ? t('theme.publish_success', 'Theme published!')
                    : t('theme.publish_local_fallback', 'Share link ready:');
            }
            if (outInput) outInput.value = data.url || window.location.href;
            if (outBox) outBox.classList.add('is-visible');
        } catch {
            if (outMsg) outMsg.textContent = t('theme.publish_error', 'Network error while publishing theme.');
            if (outBox) outBox.classList.add('is-visible');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function tryLoadUrlHashTheme() {
        const params = new URLSearchParams(window.location.search);
        const hash = params.get('theme_hash');
        if (!hash) return false;
        try {
            const padded = hash.replace(/-/g, '+').replace(/_/g, '/');
            const json = atob(padded);
            const data = JSON.parse(json);
            if (data && data.accent && data.bg && data.card_bg && data.text && data.header_bg) {
                setTheme('custom', data);
                if (data.video_bg_url) {
                    try { localStorage.setItem(STORAGE_VIDEO_KEY, data.video_bg_url); } catch {}
                }
                if (data.background) setBackground(data.background);
                if (data.custom_google_font) applyGoogleFontByName(data.custom_google_font);
                else if (data.font) setFont(data.font);
                return true;
            }
        } catch {}
        return false;
    }

    function bindDrawer() {
        const drawer = document.getElementById('dll-theme-drawer');
        const backdrop = document.getElementById('dll-drawer-backdrop');

        function openDrawer() {
            if (drawer) drawer.classList.add('is-open');
            if (backdrop) backdrop.classList.add('is-open');
            syncDrawerControls();
        }

        function closeDrawer() {
            if (drawer) drawer.classList.remove('is-open');
            if (backdrop) backdrop.classList.remove('is-open');
        }

        document.querySelectorAll('[data-open-theme-drawer]').forEach((el) => {
            el.addEventListener('click', openDrawer);
        });
        document.querySelectorAll('[data-close-theme-drawer]').forEach((el) => {
            el.addEventListener('click', closeDrawer);
        });
        if (backdrop) backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') closeDrawer();
        });

        document.querySelectorAll('[data-theme-pick]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setTheme(btn.getAttribute('data-theme-pick'));
            });
        });

        document.querySelectorAll('[data-bg-pick]').forEach((btn) => {
            btn.addEventListener('click', () => {
                setBackground(btn.getAttribute('data-bg-pick'));
            });
        });

        for (const item of CUSTOM_VAR_KEYS) {
            const colorInput = document.querySelector(`[data-custom-color="${item.field}"]`);
            const hexInput = document.querySelector(`[data-custom-hex="${item.field}"]`);

            if (colorInput) {
                colorInput.addEventListener('input', () => {
                    if (hexInput) hexInput.value = colorInput.value;
                    setTheme('custom', collectCustomInputs());
                });
            }
            if (hexInput) {
                hexInput.addEventListener('change', () => {
                    const clean = normalizeHex(hexInput.value, item.fallback);
                    hexInput.value = clean;
                    if (colorInput) colorInput.value = clean;
                    setTheme('custom', collectCustomInputs());
                });
            }
        }

        // Local Custom Font upload (.ttf / .otf / .woff / .woff2)
        const fontFileInput = document.getElementById('dll-custom-font-file');
        if (fontFileInput) {
            fontFileInput.addEventListener('change', async () => {
                const file = fontFileInput.files && fontFileInput.files[0];
                if (!file) return;
                try {
                    const buffer = await file.arrayBuffer();
                    const rec = { name: file.name, buffer };
                    await idbPut('custom_font', rec);
                    try { localStorage.removeItem(STORAGE_GFONT_KEY); } catch {}
                    const ok = await applyLocalFontRecord(rec);
                    if (window.DLLToast) {
                        window.DLLToast(ok ? `Font applied: ${file.name}` : 'Invalid font file.', ok ? 'success' : 'error');
                    }
                } catch {
                    if (window.DLLToast) window.DLLToast('Could not save local font.', 'error');
                }
                fontFileInput.value = '';
            });
        }

        // Custom Google Font by name
        const applyGFontBtn = document.getElementById('dll-apply-google-font');
        const gFontInput = document.getElementById('dll-custom-google-font');
        if (applyGFontBtn && gFontInput) {
            applyGFontBtn.addEventListener('click', async () => {
                const name = gFontInput.value.trim();
                if (!name) return;
                await idbDelete('custom_font');
                if (applyGoogleFontByName(name) && window.DLLToast) {
                    window.DLLToast(`Google Font applied: ${name}`, 'success');
                }
            });
        }

        const clearFontBtn = document.getElementById('dll-clear-custom-font');
        if (clearFontBtn) {
            clearFontBtn.addEventListener('click', () => clearCustomFont());
        }

        // Local Animated Video / GIF / Image background upload
        const bgFileInput = document.getElementById('dll-bg-local-file');
        if (bgFileInput) {
            bgFileInput.addEventListener('change', async () => {
                const file = bgFileInput.files && bgFileInput.files[0];
                if (!file) return;
                try {
                    await idbPut('bg_media', { name: file.name, type: file.type, blob: file });
                    setBackground('video');
                    if (window.DLLToast) window.DLLToast(`Local background applied: ${file.name}`, 'success');
                } catch {
                    if (window.DLLToast) window.DLLToast('Could not save local media file.', 'error');
                }
                bgFileInput.value = '';
            });
        }

        const clearLocalBgBtn = document.getElementById('dll-clear-local-bg');
        if (clearLocalBgBtn) {
            clearLocalBgBtn.addEventListener('click', async () => {
                await idbDelete('bg_media');
                updateLocalBgStatus('');
                syncVideoSource();
            });
        }

        const opacitySlider = document.getElementById('dll-bg-opacity');
        if (opacitySlider) {
            opacitySlider.addEventListener('input', () => {
                applyMediaOpacity(opacitySlider.value);
            });
        }

        const videoInput = document.getElementById('dll-video-bg-url');
        if (videoInput) {
            try {
                videoInput.value = localStorage.getItem(STORAGE_VIDEO_KEY) || CFG.defaultVideoUrl || '';
            } catch {
                videoInput.value = CFG.defaultVideoUrl || '';
            }
            videoInput.addEventListener('change', async () => {
                const url = videoInput.value.trim();
                try {
                    localStorage.setItem(STORAGE_VIDEO_KEY, url);
                } catch {}
                if (url) {
                    await idbDelete('bg_media');
                }
                if (root.dataset.bg === 'video') syncVideoSource();
            });
        }

        const publishBtn = document.getElementById('dll-publish-theme-btn');
        if (publishBtn) publishBtn.addEventListener('click', publishCustomTheme);

        const copyBtn = document.getElementById('dll-copy-share-btn');
        if (copyBtn) {
            copyBtn.addEventListener('click', async () => {
                const outInput = document.getElementById('dll-share-url');
                if (!outInput || !outInput.value) return;
                try {
                    await navigator.clipboard.writeText(outInput.value);
                    const original = copyBtn.textContent;
                    copyBtn.textContent = t('common.copied', 'Copied!');
                    setTimeout(() => { copyBtn.textContent = original; }, 1600);
                } catch {
                    outInput.select();
                    document.execCommand('copy');
                }
            });
        }

        const fontSelect = document.getElementById('dll-font-select');
        if (fontSelect) {
            fontSelect.value = root.dataset.font || CFG.activeFont || 'inter';
            fontSelect.addEventListener('change', () => {
                setFont(fontSelect.value, true);
            });
        }

        const resetBtn = document.getElementById('dll-reset-theme-btn');
        if (resetBtn) {
            resetBtn.addEventListener('click', async () => {
                try {
                    localStorage.removeItem(STORAGE_CUSTOM_KEY);
                    localStorage.removeItem(STORAGE_VIDEO_KEY);
                    localStorage.removeItem(STORAGE_GFONT_KEY);
                    localStorage.removeItem(STORAGE_OPACITY_KEY);
                } catch {}
                await idbDelete('custom_font');
                await idbDelete('bg_media');
                updateCustomFontStatus('');
                updateLocalBgStatus('');
                setTheme('dark');
                setBackground('gd-grid');
                setFont('inter', true);
            });
        }

        const saveSharedBtn = document.getElementById('dll-save-shared-theme-btn');
        if (saveSharedBtn && CFG.sharedTheme) {
            saveSharedBtn.addEventListener('click', () => {
                setTheme('custom', CFG.sharedTheme);
                if (CFG.sharedTheme.video_bg_url) {
                    try { localStorage.setItem(STORAGE_VIDEO_KEY, CFG.sharedTheme.video_bg_url); } catch {}
                }
                if (CFG.sharedTheme.background) setBackground(CFG.sharedTheme.background);
                if (CFG.sharedTheme.custom_google_font) {
                    applyGoogleFontByName(CFG.sharedTheme.custom_google_font);
                } else if (CFG.sharedTheme.font) {
                    setFont(CFG.sharedTheme.font, true);
                }
                saveSharedBtn.textContent = t('common.copied', 'Saved!');
            });
        }
    }

    function init() {
        const loadedHash = tryLoadUrlHashTheme();

        if (!loadedHash) {
            if (CFG.sharedTheme) {
                root.dataset.theme = 'custom';
                applyCustomVars(CFG.sharedTheme);
                if (CFG.sharedTheme.video_bg_url) {
                    try { localStorage.setItem(STORAGE_VIDEO_KEY, CFG.sharedTheme.video_bg_url); } catch {}
                }
                if (CFG.sharedTheme.custom_google_font) {
                    applyGoogleFontByName(CFG.sharedTheme.custom_google_font);
                }
            } else if (root.dataset.theme === 'custom') {
                const saved = readCustomTheme();
                if (saved) applyCustomVars(saved);
            }
        }

        restoreCustomFont();
        syncBackgroundEngine(root.dataset.bg || CFG.activeBackground || 'gd-grid');
        bindDrawer();
        syncDrawerControls();
    }

    window.DLLTheme = {
        setTheme,
        setBackground,
        setFont,
        publishCustomTheme,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
