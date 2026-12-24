/**
 * True DemonList — Demonlist Wrapped High-DPI PNG Card Generator (HTML5 Canvas)
 * Supports two crisp share formats:
 *   - Story Vertical (1080x1350) — ideal for Telegram channels, Stories & mobile feeds
 *   - Wide Banner (1200x630)     — ideal for Discord embeds & YouTube Community posts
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
        const ell = '...';
        const ellW = ctx.measureText(ell).width;
        let lo = 0, hi = str.length;
        while (lo < hi) {
            const mid = (lo + hi + 1) >> 1;
            if (ctx.measureText(str.slice(0, mid)).width + ellW <= maxWidth) lo = mid;
            else hi = mid - 1;
        }
        return lo > 0 ? str.slice(0, lo).trimEnd() + ell : ell;
    }

    function fitFont(ctx, text, maxWidth, weight, sizes) {
        const str = String(text || '');
        for (const sz of sizes) {
            ctx.font = `${weight} ${sz}px Inter, system-ui, sans-serif`;
            if (ctx.measureText(str).width <= maxWidth) return { size: sz, text: str };
        }
        const smallest = sizes[sizes.length - 1];
        ctx.font = `${weight} ${smallest}px Inter, system-ui, sans-serif`;
        return { size: smallest, text: truncateText(ctx, str, maxWidth) };
    }

    function normalizeSvgDataUri(src, w, h) {
        if (!/^data:image\/svg\+xml/i.test(src)) return src;
        try {
            const idx = src.indexOf(',');
            if (idx === -1) return src;
            const meta = src.slice(0, idx);
            if (/;base64/i.test(meta)) return src;
            let decoded = decodeURIComponent(src.slice(idx + 1));
            if (!/\bwidth\s*=/.test(decoded) || !/\bheight\s*=/.test(decoded)) {
                decoded = decoded.replace(/<svg\b/i, `<svg width="${Math.round(w)}" height="${Math.round(h)}"`);
            }
            decoded = decoded.replace(/(<rect\b[^>]*width="64"[^>]*height="64"[^>]*)\brx="[^"]*"/i, '$1rx="0"');
            return `${meta},${encodeURIComponent(decoded)}`;
        } catch {
            return src;
        }
    }

    function loadImg(src, useCors, timeoutMs = 5500) {
        return new Promise((resolve) => {
            if (!src) { resolve(null); return; }
            const img = new Image();
            let done = false;
            const finish = (v) => { if (!done) { done = true; clearTimeout(t); resolve(v); } };
            const t = setTimeout(() => finish(null), timeoutMs);
            if (useCors) img.crossOrigin = 'anonymous';
            img.onload = () => finish((img.naturalWidth || img.width) > 0 ? img : null);
            img.onerror = () => finish(null);
            img.src = src;
        });
    }

    async function loadAvatar(rawSrc, size) {
        const src = String(rawSrc || '').trim();
        if (!src) return null;
        if (src.startsWith('data:image/')) {
            return loadImg(normalizeSvgDataUri(src, size * 2, size * 2), false);
        }
        let u = null;
        try { u = new URL(src, window.location.origin); } catch { return null; }
        if (u.origin === window.location.origin) return loadImg(u.href, true);
        if (u.protocol !== 'https:') return null;
        const direct = await loadImg(u.href, true, 4000);
        if (direct) return direct;
        const base = (window.DLL_CONFIG && window.DLL_CONFIG.basePath) || '';
        return loadImg(`${base}/api/image-proxy?url=${encodeURIComponent(u.href)}`, true, 6500);
    }

    function drawRoundedCover(ctx, img, x, y, w, h, r, borderCol, borderW = 3) {
        const iw = img.naturalWidth || img.width || w;
        const ih = img.naturalHeight || img.height || h;
        const scale = Math.max(w / iw, h / ih);
        const dw = iw * scale;
        const dh = ih * scale;
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.45)';
        ctx.shadowBlur = 24;
        ctx.shadowOffsetY = 8;
        roundRect(ctx, x, y, w, h, r);
        ctx.fillStyle = 'rgba(15,23,42,0.85)';
        ctx.fill();
        ctx.restore();

        ctx.save();
        roundRect(ctx, x, y, w, h, r);
        ctx.clip();
        ctx.drawImage(img, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
        ctx.restore();

        ctx.save();
        roundRect(ctx, x, y, w, h, r);
        ctx.lineWidth = borderW;
        ctx.strokeStyle = borderCol;
        ctx.stroke();
        ctx.restore();
    }

    function drawBackdrop(ctx, W, H, pal) {
        const grad = ctx.createLinearGradient(0, 0, W, H);
        grad.addColorStop(0, pal.bg);
        grad.addColorStop(1, pal.card);
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, H);

        const g1 = ctx.createRadialGradient(W * 0.18, H * 0.14, 20, W * 0.18, H * 0.14, W * 0.55);
        g1.addColorStop(0, pal.accent + '55');
        g1.addColorStop(1, 'transparent');
        ctx.fillStyle = g1;
        ctx.fillRect(0, 0, W, H);

        const g2 = ctx.createRadialGradient(W * 0.85, H * 0.86, 20, W * 0.85, H * 0.86, W * 0.50);
        g2.addColorStop(0, pal.accent2 + '44');
        g2.addColorStop(1, 'transparent');
        ctx.fillStyle = g2;
        ctx.fillRect(0, 0, W, H);

        roundRect(ctx, 40, 40, W - 80, H - 80, 32);
        ctx.fillStyle = 'rgba(15, 23, 42, 0.62)';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.14)';
        ctx.stroke();
    }

    function drawTile(ctx, x, y, w, h, label, value, pal, accent = false) {
        roundRect(ctx, x, y, w, h, 20);
        ctx.fillStyle = accent ? 'rgba(99, 102, 241, 0.14)' : 'rgba(255, 255, 255, 0.05)';
        ctx.fill();
        ctx.lineWidth = accent ? 2 : 1.5;
        ctx.strokeStyle = accent ? pal.accent : 'rgba(255, 255, 255, 0.10)';
        ctx.stroke();

        ctx.fillStyle = pal.muted;
        const lblFit = fitFont(ctx, String(label).toUpperCase(), w - 40, 700, [16, 14, 12.5]);
        ctx.fillText(lblFit.text, x + 22, y + 36);

        ctx.fillStyle = accent ? pal.accent : pal.text;
        const fit = fitFont(ctx, String(value || '—'), w - 44, 900, [40, 32, 26]);
        ctx.fillText(fit.text, x + 22, y + h - 26);
    }

    function renderStoryCanvas(data, pal, avatarImg) {
        const W = 1080, H = 1350;
        const canvas = document.createElement('canvas');
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        drawBackdrop(ctx, W, H, pal);

        const padX = 84;
        const innerW = W - padX * 2; // 912

        // Header: Site + WRAPPED Pill
        ctx.fillStyle = pal.accent;
        ctx.font = '800 24px Inter, system-ui, sans-serif';
        ctx.fillText(truncateText(ctx, `${data.site || 'TRUE DEMONLIST'}  •  WRAPPED`, 600).toUpperCase(), padX, 110);

        const periodStr = String(data.period_label || '2026').toUpperCase();
        ctx.font = '800 22px Inter, system-ui, sans-serif';
        const pillW = Math.min(280, Math.max(120, Math.ceil(ctx.measureText(periodStr).width) + 42));
        roundRect(ctx, W - padX - pillW, 78, pillW, 48, 24);
        ctx.fillStyle = pal.accent;
        ctx.fill();
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'center';
        ctx.fillText(truncateText(ctx, periodStr, pillW - 24), W - padX - pillW / 2, 110);
        ctx.textAlign = 'left';

        // Player Row + Right Avatar
        const avSize = 176;
        const avX = W - padX - avSize;
        const avY = 160;
        if (avatarImg) {
            drawRoundedCover(ctx, avatarImg, avX, avY, avSize, avSize, 38, pal.accent, 3);
        }
        const nameMaxW = avatarImg ? (avX - padX - 28) : innerW;
        const fullTitle = (data.clan ? `[${data.clan}] ` : '') + (data.name || 'Player');
        ctx.fillStyle = pal.text;
        const titleFit = fitFont(ctx, fullTitle, nameMaxW, 900, [62, 50, 40]);
        ctx.fillText(titleFit.text, padX, 248);

        const loc = [data.country, data.subdivision].filter(Boolean).join(' / ');
        if (loc) {
            ctx.fillStyle = pal.muted;
            ctx.font = '600 26px Inter, system-ui, sans-serif';
            ctx.fillText(truncateText(ctx, loc, nameMaxW), padX, 296);
        }

        // 2x2 KPI Grid
        const gap = 24;
        const halfW = (innerW - gap) / 2; // 444
        drawTile(ctx, padX, 384, halfW, 134, data.lbl_beaten || 'BEATEN', String(data.beaten_count ?? 0), pal, true);
        drawTile(ctx, padX + halfW + gap, 384, halfW, 134, data.lbl_points || 'POINTS EARNED', `+${data.points_earned || '0.00'} pts`, pal, false);
        drawTile(ctx, padX, 542, halfW, 134, data.lbl_rank || 'WORLD RANK', data.world_rank || '—', pal, false);
        drawTile(ctx, padX + halfW + gap, 542, halfW, 134, data.lbl_total_pts || 'TOTAL POINTS', `${data.total_points || '0.00'} pts`, pal, false);

        // Hardest Banner
        drawTile(ctx, padX, 700, innerW, 128, data.lbl_hardest || 'HARDEST DEMON', data.hardest || '—', pal, true);

        // Favorite Gameplay Tag + Favorite GD Version
        drawTile(ctx, padX, 852, halfW, 120, data.lbl_fav_tag || 'FAVORITE TAG', data.fav_gameplay || '—', pal, false);
        drawTile(ctx, padX + halfW + gap, 852, halfW, 120, data.lbl_fav_ver || 'FAVORITE GD VERSION', data.fav_version || '—', pal, false);

        // Tier Breakdown Card
        roundRect(ctx, padX, 996, innerW, 212, 22);
        ctx.fillStyle = 'rgba(255,255,255,0.04)';
        ctx.fill();
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = 'rgba(255,255,255,0.10)';
        ctx.stroke();

        ctx.fillStyle = pal.muted;
        ctx.font = '700 18px Inter, system-ui, sans-serif';
        ctx.fillText(String(data.lbl_tiers || 'TIER BREAKDOWN').toUpperCase(), padX + 26, 1036);

        const tiers = data.tiers || { main: 0, extended: 0, advanced: 0, unbounded: 0 };
        const tierList = [
            { label: 'Main', val: Number(tiers.main || 0), col: pal.accent },
            { label: 'Extended', val: Number(tiers.extended || 0), col: pal.accent2 },
            { label: 'Advanced', val: Number(tiers.advanced || 0), col: '#f59e0b' },
            { label: 'Unbounded', val: Number(tiers.unbounded || 0), col: '#94a3b8' },
        ];
        const maxTier = Math.max(1, ...tierList.map((t) => t.val));
        const barColW = (innerW - 52 - 3 * 18) / 4;
        tierList.forEach((t, idx) => {
            const bx = padX + 26 + idx * (barColW + 18);
            const by = 1064;
            roundRect(ctx, bx, by, barColW, 118, 14);
            ctx.fillStyle = 'rgba(255,255,255,0.04)';
            ctx.fill();

            ctx.fillStyle = pal.muted;
            ctx.font = '700 16px Inter, system-ui, sans-serif';
            ctx.fillText(t.label, bx + 16, by + 30);

            ctx.fillStyle = pal.text;
            ctx.font = '900 34px Inter, system-ui, sans-serif';
            ctx.fillText(String(t.val), bx + 16, by + 76);

            // Progress strip
            const trackW = barColW - 32;
            roundRect(ctx, bx + 16, by + 94, trackW, 10, 5);
            ctx.fillStyle = 'rgba(255,255,255,0.09)';
            ctx.fill();
            if (t.val > 0) {
                roundRect(ctx, bx + 16, by + 94, Math.max(12, Math.round(trackW * (t.val / maxTier))), 10, 5);
                ctx.fillStyle = t.col;
                ctx.fill();
            }
        });

        // Footer watermark
        ctx.fillStyle = pal.muted;
        ctx.font = '600 18px Inter, system-ui, sans-serif';
        ctx.fillText(String(data.site || 'True DemonList') + '  •  Demonlist Wrapped', padX, H - 72);

        return canvas;
    }

    function renderWideCanvas(data, pal, avatarImg) {
        const W = 1200, H = 630;
        const canvas = document.createElement('canvas');
        canvas.width = W;
        canvas.height = H;
        const ctx = canvas.getContext('2d');
        if (!ctx) return null;

        drawBackdrop(ctx, W, H, pal);

        const padX = 84;
        const innerW = W - padX * 2; // 1032

        ctx.fillStyle = pal.accent;
        ctx.font = '800 22px Inter, system-ui, sans-serif';
        ctx.fillText(`${String(data.site || 'True DemonList').toUpperCase()}  •  WRAPPED  •  ${String(data.period_label || '').toUpperCase()}`, padX, 102);

        const avSize = 158;
        const avX = W - padX - avSize;
        const avY = 82;
        if (avatarImg) {
            drawRoundedCover(ctx, avatarImg, avX, avY, avSize, avSize, 34, pal.accent, 3);
        }
        const leftW = avatarImg ? (avX - padX - 28) : innerW;
        const fullTitle = (data.clan ? `[${data.clan}] ` : '') + (data.name || 'Player');
        ctx.fillStyle = pal.text;
        const titleFit = fitFont(ctx, fullTitle, leftW, 900, [56, 46, 38]);
        ctx.fillText(titleFit.text, padX, 184);

        const loc = [data.country, data.subdivision].filter(Boolean).join(' / ');
        if (loc) {
            ctx.fillStyle = pal.muted;
            ctx.font = '600 24px Inter, system-ui, sans-serif';
            ctx.fillText(truncateText(ctx, loc, leftW), padX, 226);
        }

        // Row 1: 4 compact tiles
        const g = 20;
        const colW = (innerW - g * 3) / 4; // 243
        drawTile(ctx, padX, 276, colW, 122, data.lbl_beaten || 'BEATEN', String(data.beaten_count ?? 0), pal, true);
        drawTile(ctx, padX + (colW + g), 276, colW, 122, data.lbl_points || 'POINTS', `+${data.points_earned || '0.00'}`, pal, false);
        drawTile(ctx, padX + (colW + g) * 2, 276, colW, 122, data.lbl_rank || 'WORLD RANK', data.world_rank || '—', pal, false);
        drawTile(ctx, padX + (colW + g) * 3, 276, colW, 122, data.lbl_fav_tag || 'FAV TAG', data.fav_gameplay || '—', pal, false);

        // Row 2: Hardest + GD Version
        const hardW = innerW - colW - g;
        drawTile(ctx, padX, 420, hardW, 118, data.lbl_hardest || 'HARDEST DEMON', data.hardest || '—', pal, false);
        drawTile(ctx, padX + hardW + g, 420, colW, 118, data.lbl_fav_ver || 'GD VERSION', data.fav_version || '—', pal, false);

        return canvas;
    }

    function downloadCanvas(canvas, filename) {
        const url = canvas.toDataURL('image/png');
        const a = document.createElement('a');
        a.download = filename;
        a.href = url;
        document.body.appendChild(a);
        a.click();
        a.remove();
        if (window.DLLToast) window.DLLToast('Wrapped PNG downloaded!', 'success');
    }

    async function generateWrapped(data, format) {
        const pal = readThemePalette();
        const avatarImg = await loadAvatar(data.avatar, 180);
        const safeName = String(data.name || 'player').toLowerCase().replace(/[^a-z0-9_-]+/g, '-');
        const safePer = String(data.period_label || 'wrapped').toLowerCase().replace(/[^a-z0-9а-яё_-]+/gi, '-');
        const filename = `${safeName}-wrapped-${safePer}-${format}.png`;

        const render = (img) => (format === 'wide' ? renderWideCanvas(data, pal, img) : renderStoryCanvas(data, pal, img));
        const canvas = render(avatarImg);
        if (!canvas) return;
        try {
            downloadCanvas(canvas, filename);
        } catch {
            const fb = render(null);
            if (fb) downloadCanvas(fb, filename);
        }
    }

    document.addEventListener('click', async (ev) => {
        const btn = ev.target.closest('[data-wrapped-download]');
        if (!btn) return;
        if (btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        try {
            const fmt = btn.getAttribute('data-wrapped-download') || 'story';
            const holder = document.getElementById('dll-wrapped-payload');
            const payload = JSON.parse((holder && holder.textContent) || '{}');
            await generateWrapped(payload, fmt);
        } catch {}
        delete btn.dataset.busy;
    });
})();
