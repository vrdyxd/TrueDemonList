/**
 * True DemonList — High-DPI PNG Share Card Generator (HTML5 Canvas) & Profile Discord Modal
 * Generates crisp 1200x630 PNG cards for Player Profiles and Levels with zero server overhead.
 */
(() => {
    'use strict';

    function roundRect(ctx, x, y, w, h, r) {
        const radius = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + radius, y);
        ctx.lineTo(x + w - radius, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
        ctx.lineTo(x + w, y + h - radius);
        ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
        ctx.lineTo(x + radius, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - radius);
        ctx.lineTo(x, y + radius);
        ctx.quadraticCurveTo(x, y, x + radius, y);
        ctx.closePath();
    }

    function readThemePalette() {
        const st = getComputedStyle(document.documentElement);
        return {
            bg: st.getPropertyValue('--bg').trim() || '#0b0f1a',
            card: st.getPropertyValue('--card-bg').trim() || '#131b2e',
            accent: st.getPropertyValue('--accent').trim() || '#6366f1',
            accent2: st.getPropertyValue('--accent-secondary').trim() || '#22d3ee',
            text: st.getPropertyValue('--text').trim() || '#f1f5f9',
            muted: st.getPropertyValue('--text-muted').trim() || '#94a3b8',
        };
    }

    function truncateText(ctx, text, maxWidth) {
        const str = String(text || '');
        if (maxWidth <= 0 || ctx.measureText(str).width <= maxWidth) return str;
        const ellipsis = '...';
        const ellW = ctx.measureText(ellipsis).width;
        let lo = 0;
        let hi = str.length;
        while (lo < hi) {
            const mid = (lo + hi + 1) >> 1;
            if (ctx.measureText(str.slice(0, mid)).width + ellW <= maxWidth) {
                lo = mid;
            } else {
                hi = mid - 1;
            }
        }
        return lo > 0 ? str.slice(0, lo).trimEnd() + ellipsis : ellipsis;
    }

    function fitFontAndTruncate(ctx, text, maxWidth, weight, sizes) {
        const str = String(text || '');
        for (let i = 0; i < sizes.length; i++) {
            const sz = sizes[i];
            ctx.font = `${weight} ${sz}px Inter, system-ui, sans-serif`;
            if (ctx.measureText(str).width <= maxWidth) {
                return { fontSize: sz, text: str };
            }
        }
        const smallest = sizes[sizes.length - 1];
        ctx.font = `${weight} ${smallest}px Inter, system-ui, sans-serif`;
        return { fontSize: smallest, text: truncateText(ctx, str, maxWidth) };
    }

    function normalizeSvgDataUri(src, w, h) {
        if (!/^data:image\/svg\+xml/i.test(src)) return src;
        try {
            const commaIdx = src.indexOf(',');
            if (commaIdx === -1) return src;
            const meta = src.slice(0, commaIdx);
            const rawBody = src.slice(commaIdx + 1);
            if (/;base64/i.test(meta)) return src;
            const decoded = decodeURIComponent(rawBody);
            if (!/<svg\b/i.test(decoded)) return src;
            let patched = decoded;
            if (!/\bwidth\s*=/.test(patched) || !/\bheight\s*=/.test(patched)) {
                patched = patched.replace(
                    /<svg\b/i,
                    `<svg width="${Math.round(w)}" height="${Math.round(h)}"`
                );
            }
            // Let canvas clip control corner radius cleanly for full-bleed SVG monograms
            patched = patched.replace(/(<rect\b[^>]*width="64"[^>]*height="64"[^>]*)\brx="[^"]*"/i, '$1rx="0"');
            return `${meta},${encodeURIComponent(patched)}`;
        } catch {
            return src;
        }
    }

    function loadImageElement(src, useCors, timeoutMs = 6000) {
        return new Promise((resolve) => {
            if (!src) {
                resolve(null);
                return;
            }
            const img = new Image();
            let done = false;
            const finish = (val) => {
                if (done) return;
                done = true;
                clearTimeout(timer);
                resolve(val);
            };
            const timer = setTimeout(() => finish(null), timeoutMs);
            if (useCors) img.crossOrigin = 'anonymous';
            img.onload = () => {
                const iw = img.naturalWidth || img.width;
                const ih = img.naturalHeight || img.height;
                finish(iw > 0 && ih > 0 ? img : null);
            };
            img.onerror = () => finish(null);
            img.src = src;
        });
    }

    async function loadImageForCanvas(rawSrc, targetW, targetH) {
        const src = String(rawSrc || '').trim();
        if (!src) return null;

        if (src.startsWith('data:image/')) {
            return loadImageElement(normalizeSvgDataUri(src, targetW * 2, targetH * 2), false);
        }

        let resolvedUrl = null;
        try {
            resolvedUrl = new URL(src, window.location.origin);
        } catch {
            return null;
        }

        if (resolvedUrl.origin === window.location.origin) {
            return loadImageElement(resolvedUrl.href, true);
        }

        if (resolvedUrl.protocol !== 'https:') return null;

        // Try direct CORS first (fast for CORS-enabled CDNs), fall back to same-origin proxy
        const direct = await loadImageElement(resolvedUrl.href, true, 4500);
        if (direct) return direct;

        const base = (window.DLL_CONFIG && window.DLL_CONFIG.basePath) || '';
        const proxyUrl = `${base}/api/image-proxy?url=${encodeURIComponent(resolvedUrl.href)}`;
        return loadImageElement(proxyUrl, true, 6500);
    }

    function drawRoundedImageCover(ctx, img, x, y, w, h, radius, borderColor, borderWidth = 2) {
        const iw = img.naturalWidth || img.width || w;
        const ih = img.naturalHeight || img.height || h;
        const scale = Math.max(w / iw, h / ih);
        const drawW = iw * scale;
        const drawH = ih * scale;
        const dx = x + (w - drawW) / 2;
        const dy = y + (h - drawH) / 2;

        // Drop shadow backdrop
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.45)';
        ctx.shadowBlur = 22;
        ctx.shadowOffsetX = 0;
        ctx.shadowOffsetY = 8;
        roundRect(ctx, x, y, w, h, radius);
        ctx.fillStyle = 'rgba(15, 23, 42, 0.85)';
        ctx.fill();
        ctx.restore();

        // Clipped cover image
        ctx.save();
        roundRect(ctx, x, y, w, h, radius);
        ctx.clip();
        ctx.drawImage(img, dx, dy, drawW, drawH);
        ctx.restore();

        // Crisp border overlay
        if (borderWidth > 0 && borderColor) {
            ctx.save();
            roundRect(ctx, x, y, w, h, radius);
            ctx.lineWidth = borderWidth;
            ctx.strokeStyle = borderColor;
            ctx.stroke();
            ctx.restore();
        }
    }

    function drawBaseCanvas(ctx, pal, siteName, tagLine) {
        const W = 1200, H = 630;
        const grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, pal.bg);
        grad.addColorStop(1, pal.card);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        // Decorative geometric glow blobs
        const g1 = ctx.createRadialGradient(180, 120, 20, 180, 120, 380);
        g1.addColorStop(0, pal.accent + '44');
        g1.addColorStop(1, 'transparent');
        ctx.fillStyle = g1;
        ctx.fillRect(0, 0, W, H);

        const g2 = ctx.createRadialGradient(1040, 520, 20, 1040, 520, 360);
        g2.addColorStop(0, pal.accent2 + '33');
        g2.addColorStop(1, 'transparent');
        ctx.fillStyle = g2;
        ctx.fillRect(0, 0, W, H);

        // Outer glass card frame
        roundRect(ctx, 44, 44, W - 88, H - 88, 28);
        ctx.fillStyle = 'rgba(15, 23, 42, 0.56)';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'rgba(255,255,255,0.14)';
        ctx.stroke();

        // Top site badge
        ctx.fillStyle = pal.accent;
        ctx.font = '800 22px Inter, system-ui, sans-serif';
        ctx.fillText(truncateText(ctx, String(siteName || 'True DemonList').toUpperCase(), 660), 88, 104);
        ctx.fillStyle = pal.muted;
        ctx.font = '600 18px Inter, system-ui, sans-serif';
        ctx.fillText(tagLine, 88, 134);
    }

    function drawStatTile(ctx, x, y, w, h, label, value, pal, highlight = false) {
        roundRect(ctx, x, y, w, h, 16);
        ctx.fillStyle = 'rgba(255,255,255,0.05)';
        ctx.fill();
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = highlight ? pal.accent : 'rgba(255,255,255,0.10)';
        ctx.stroke();

        ctx.fillStyle = pal.muted;
        ctx.font = '700 16px Inter, system-ui, sans-serif';
        ctx.fillText(truncateText(ctx, label.toUpperCase(), w - 44), x + 22, y + 36);

        ctx.fillStyle = highlight ? pal.accent : pal.text;
        ctx.font = '800 34px Inter, system-ui, sans-serif';
        const vStr = String(value || '—');
        ctx.fillText(truncateText(ctx, vStr, w - 44), x + 22, y + 84);
    }

    function downloadCanvas(canvas, filename) {
        const dataUrl = canvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.download = filename;
        link.href = dataUrl;
        document.body.appendChild(link);
        link.click();
        link.remove();
        if (window.DLLToast) window.DLLToast('PNG card downloaded!', 'success');
    }

    function renderPlayerCardCanvas(data, pal, avatarImg) {
        const canvas = document.createElement('canvas');
        canvas.width = 1200;
        canvas.height = 630;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        drawBaseCanvas(ctx, pal, data.site || 'True DemonList', 'PLAYER PROFILE CARD');

        // Top-right player avatar (rounded square matching profile sidebar)
        const avSize = 180;
        const avX = 1112 - avSize;
        const avY = 82;
        if (avatarImg) {
            drawRoundedImageCover(ctx, avatarImg, avX, avY, avSize, avSize, 40, pal.accent, 3);
        }

        const leftMaxW = avatarImg ? (avX - 32 - 88) : (1112 - 88);

        // Player Name + Clan
        const title = (data.clan ? `[${data.clan}] ` : '') + (data.name || 'Player');
        ctx.fillStyle = pal.text;
        const fitted = fitFontAndTruncate(ctx, title, leftMaxW, 900, [58, 48, 40]);
        ctx.fillText(fitted.text, 88, 220);

        // Country / Subdivision (Oblast) separated by " / " when subdivision is set
        const country = String(data.country || '').trim();
        const subdivision = String(data.subdivision || '').trim();
        const locationLine = [country, subdivision].filter(Boolean).join(' / ');
        if (locationLine) {
            ctx.fillStyle = pal.muted;
            ctx.font = '600 24px Inter, system-ui, sans-serif';
            ctx.fillText(truncateText(ctx, locationLine, leftMaxW), 88, 264);
        }

        // 3 KPI tiles
        drawStatTile(ctx, 88, 304, 320, 112, 'World Rank', data.rank || '—', pal, true);
        drawStatTile(ctx, 434, 304, 340, 112, 'List Points', `${data.points || '0.00'} pts`, pal, false);
        drawStatTile(ctx, 800, 304, 312, 112, 'Completed', String(data.completed ?? 0), pal, false);

        // Hardest banner tile
        drawStatTile(ctx, 88, 440, 1024, 108, 'Hardest Demon', data.hardest || '—', pal, false);

        return canvas;
    }

    async function generatePlayerCard(data) {
        const pal = readThemePalette();
        const avatarImg = await loadImageForCanvas(data.avatar, 180, 180);
        const safeName = String(data.name || 'player').toLowerCase().replace(/[^a-z0-9_-]+/g, '-');
        const filename = `${safeName}-card.png`;

        const canvas = renderPlayerCardCanvas(data, pal, avatarImg);
        if (!canvas) return;
        try {
            downloadCanvas(canvas, filename);
        } catch {
            // Fallback without remote image if browser tainted canvas
            const fallbackCanvas = renderPlayerCardCanvas(data, pal, null);
            if (fallbackCanvas) downloadCanvas(fallbackCanvas, filename);
        }
    }

    function renderLevelCardCanvas(data, pal, thumbImg) {
        const canvas = document.createElement('canvas');
        canvas.width = 1200;
        canvas.height = 630;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        drawBaseCanvas(ctx, pal, data.site || 'True DemonList', 'OFFICIAL LEVEL CARD');

        // Top-right 16:9 level preview thumbnail (aligned with 3rd KPI tile right edge)
        const thumbW = 324;
        const thumbH = 182;
        const thumbX = 1112 - thumbW;
        const thumbY = 82;
        if (thumbImg) {
            drawRoundedImageCover(ctx, thumbImg, thumbX, thumbY, thumbW, thumbH, 18, 'rgba(255,255,255,0.22)', 2);
        }

        const leftRightEdge = thumbImg ? (thumbX - 28) : 1112;

        // Rank pill (dynamically sized and centered)
        const rankStr = `#${data.rank || 1}`;
        ctx.font = '900 30px Inter, system-ui, sans-serif';
        const pillW = Math.max(116, Math.ceil(ctx.measureText(rankStr).width) + 52);
        roundRect(ctx, 88, 168, pillW, 56, 28);
        ctx.fillStyle = pal.accent;
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.fillText(rankStr, 88 + pillW / 2, 206);
        ctx.textAlign = 'left';

        // Level Name
        const nameX = 88 + pillW + 20;
        const nameMaxW = Math.max(120, leftRightEdge - nameX);
        ctx.fillStyle = pal.text;
        const lvTitle = String(data.name || 'Level');
        const fitted = fitFontAndTruncate(ctx, lvTitle, nameMaxW, 900, [52, 44, 36]);
        ctx.fillText(fitted.text, nameX, 212);

        // Publisher / Verifier sub-line
        ctx.fillStyle = pal.muted;
        ctx.font = '600 22px Inter, system-ui, sans-serif';
        const sub = `by ${data.publisher || 'Unknown'}  |  Verified by ${data.verifier || 'Unknown'}`;
        ctx.fillText(truncateText(ctx, sub, leftRightEdge - 88), 88, 268);

        drawStatTile(ctx, 88, 314, 325, 112, '100% Score', `${data.score_full || '0.00'} pts`, pal, true);
        drawStatTile(ctx, 438, 314, 325, 112, `List % (${data.req || 100}%)`, data.score_list || '100% only', pal, false);
        drawStatTile(ctx, 788, 314, 324, 112, 'Victors', String(data.victors ?? 0), pal, false);

        const bottomRight = data.enjoyment ? `Enjoyment: ${data.enjoyment}/10` : `Level ID: ${data.level_id || '—'}`;
        drawStatTile(ctx, 88, 450, 1024, 102, 'Info', `${bottomRight}   •   Length: ${data.length || '—'}`, pal, false);

        return canvas;
    }

    async function generateLevelCard(data) {
        const pal = readThemePalette();
        let thumbImg = await loadImageForCanvas(data.thumbnail, 324, 182);
        if (!thumbImg && data.fallback_thumbnail) {
            thumbImg = await loadImageForCanvas(data.fallback_thumbnail, 324, 182);
        }

        const safeName = String(data.name || 'level').toLowerCase().replace(/[^a-z0-9_-]+/g, '-');
        const filename = `level-${data.rank || 1}-${safeName}.png`;

        const canvas = renderLevelCardCanvas(data, pal, thumbImg);
        if (!canvas) return;
        try {
            downloadCanvas(canvas, filename);
        } catch {
            const fallbackCanvas = renderLevelCardCanvas(data, pal, null);
            if (fallbackCanvas) downloadCanvas(fallbackCanvas, filename);
        }
    }

    function openProfileDiscordModal(handle) {
        let bg = document.getElementById('dll-prof-dc-bg');
        let modal = document.getElementById('dll-prof-dc-modal');
        if (!bg) {
            bg = document.createElement('div');
            bg.id = 'dll-prof-dc-bg';
            bg.className = 'dll-modal-backdrop';
            modal = document.createElement('div');
            modal.id = 'dll-prof-dc-modal';
            modal.className = 'dll-modal';
            modal.setAttribute('role', 'dialog');
            modal.setAttribute('aria-modal', 'true');
            modal.innerHTML = `
                <div class="dll-modal-head">
                    <h3 style="margin:0;display:flex;align-items:center;gap:8px;">Discord</h3>
                    <button type="button" class="dll-btn dll-btn-sm" data-close-pdc aria-label="Close"><svg class="dll-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
                </div>
                <div style="display:flex;align-items:center;gap:8px;padding:12px 14px;border-radius:8px;background:var(--input-bg);border:1px solid var(--card-border);">
                    <code id="dll-prof-dc-handle" style="font-size:1.05rem;font-weight:800;flex:1;user-select:all;"></code>
                    <button type="button" class="dll-btn dll-btn-primary dll-btn-sm" id="dll-prof-dc-copy">Copy</button>
                </div>`;
            document.body.append(bg, modal);
            const close = () => { bg.classList.remove('is-open'); modal.classList.remove('is-open'); };
            bg.addEventListener('click', close);
            modal.querySelector('[data-close-pdc]').addEventListener('click', close);
            modal.querySelector('#dll-prof-dc-copy').addEventListener('click', async () => {
                const txt = modal.querySelector('#dll-prof-dc-handle').textContent || '';
                try { await navigator.clipboard.writeText(txt); } catch {}
                if (window.DLLToast) window.DLLToast('Discord: ' + txt, 'success');
            });
        }
        modal.querySelector('#dll-prof-dc-handle').textContent = handle;
        bg.classList.add('is-open');
        modal.classList.add('is-open');
    }

    document.addEventListener('click', async (ev) => {
        const pBtn = ev.target.closest('[data-share-card-player]');
        if (pBtn) {
            if (pBtn.dataset.generating === '1') return;
            pBtn.dataset.generating = '1';
            try {
                await generatePlayerCard(JSON.parse(pBtn.getAttribute('data-share-card-player') || '{}'));
            } catch {}
            delete pBtn.dataset.generating;
            return;
        }
        const lBtn = ev.target.closest('[data-share-card-level]');
        if (lBtn) {
            if (lBtn.dataset.generating === '1') return;
            lBtn.dataset.generating = '1';
            try {
                await generateLevelCard(JSON.parse(lBtn.getAttribute('data-share-card-level') || '{}'));
            } catch {}
            delete lBtn.dataset.generating;
            return;
        }
        const dcBtn = ev.target.closest('[data-open-profile-discord]');
        if (dcBtn) {
            const h = dcBtn.getAttribute('data-open-profile-discord') || '';
            if (h) openProfileDiscordModal(h);
        }
    });
})();
