/**
 * True DemonList — Level Banner Engine (Static at Rest, Animates on Hover)
 *
 * Handles 3 animated banner configurations seamlessly:
 *  1. Separate static preview + animated GIF/WebP/SVG: lazy-loads animated asset on first hover.
 *  2. Single animated GIF/WebP/SVG (no static preview): draws Frame 0 onto a <canvas> at rest
 *     (works cross-origin with drawImage!), cross-fades to live animating <img> on hover.
 *  3. Video banner (MP4/WebM): paused on first frame at rest, plays smoothly on hover/focus.
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};
    const reducedMotion = () =>
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function drawCover(ctx, img, w, h, posStr) {
        const iw = img.naturalWidth || img.width || 800;
        const ih = img.naturalHeight || img.height || 180;
        if (!iw || !ih || !w || !h) return;

        const scale = Math.max(w / iw, h / ih);
        const dw = iw * scale;
        const dh = ih * scale;

        let px = 0.5;
        let py = 0.5;
        const tokens = String(posStr || 'center').split(/\s+/);
        const mapToken = (tok) => {
            if (tok === 'left' || tok === 'top') return 0;
            if (tok === 'right' || tok === 'bottom') return 1;
            if (tok === 'center') return 0.5;
            if (tok.endsWith('%')) return Math.max(0, Math.min(1, parseFloat(tok) / 100));
            return 0.5;
        };
        if (tokens.length === 1) {
            if (tokens[0] === 'top' || tokens[0] === 'bottom') {
                py = mapToken(tokens[0]);
            } else {
                px = mapToken(tokens[0]);
            }
        } else if (tokens.length >= 2) {
            px = mapToken(tokens[0]);
            py = mapToken(tokens[1]);
        }

        const dx = (w - dw) * px;
        const dy = (h - dh) * py;
        ctx.clearRect(0, 0, w, h);
        ctx.drawImage(img, dx, dy, dw, dh);
    }

    function freezeFirstFrame(canvas) {
        if (!canvas || canvas.dataset.frozen === '1') return;
        const src = canvas.getAttribute('data-freeze-src');
        if (!src) return;
        canvas.dataset.frozen = '1';

        const probe = new Image();
        probe.decoding = 'async';
        probe.onerror = () => {
            canvas.style.display = 'none';
            const wrap = canvas.closest('.dll-banner-backdrop');
            if (wrap) wrap.classList.add('is-banner-broken');
        };
        probe.onload = () => {
            const rect = canvas.getBoundingClientRect();
            const w = Math.max(320, Math.round(rect.width || 640));
            const h = Math.max(120, Math.round(rect.height || 160));
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            if (ctx) {
                drawCover(ctx, probe, w, h, canvas.getAttribute('data-banner-pos') || 'center');
            }
        };
        probe.src = src;
    }

    const canvasObserver = ('IntersectionObserver' in window)
        ? new IntersectionObserver((entries, obs) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    freezeFirstFrame(entry.target);
                    obs.unobserve(entry.target);
                }
            }
        }, { rootMargin: '180px 0px' })
        : null;

    function bindCard(card) {
        if (!card || card.dataset.bannerBound === '1') return;
        card.dataset.bannerBound = '1';

        // Graceful onerror fallback for broken external banner images/videos (item 6.7)
        card.querySelectorAll('.dll-banner-still, .dll-banner-animated').forEach((mediaEl) => {
            if (mediaEl.tagName === 'IMG' || mediaEl.tagName === 'VIDEO') {
                mediaEl.addEventListener('error', () => {
                    mediaEl.style.display = 'none';
                    card.classList.remove('is-banner-playing');
                }, { once: true });
            }
        });

        const stillCanvas = card.querySelector('canvas.dll-banner-still[data-freeze-src]');
        if (stillCanvas) {
            if (canvasObserver) {
                canvasObserver.observe(stillCanvas);
            } else {
                freezeFirstFrame(stillCanvas);
            }
        }

        if (!card.classList.contains('has-animated-banner')) return;
        if (CFG.animatedBannersEnabled === false) return;

        const animEl = card.querySelector('.dll-banner-animated');
        if (!animEl) return;

        const startAnim = () => {
            if (reducedMotion()) return;
            const src = animEl.getAttribute('data-animated-src');
            if (!src) return;

            if (animEl.tagName === 'VIDEO') {
                if (!animEl.getAttribute('src')) {
                    animEl.setAttribute('src', src);
                }
                card.classList.add('is-banner-playing');
                animEl.play().catch(() => {});
            } else if (animEl.tagName === 'IMG') {
                if (!animEl.getAttribute('src')) {
                    animEl.setAttribute('src', src);
                }
                card.classList.add('is-banner-playing');
            }
        };

        const stopAnim = () => {
            card.classList.remove('is-banner-playing');
            if (animEl.tagName === 'VIDEO') {
                try {
                    animEl.pause();
                } catch {}
            }
        };

        card.addEventListener('mouseenter', startAnim);
        card.addEventListener('mouseleave', stopAnim);
        card.addEventListener('focusin', startAnim);
        card.addEventListener('focusout', stopAnim);
    }

    function init(rootNode = document) {
        const scope = rootNode && rootNode.querySelectorAll ? rootNode : document;
        scope.querySelectorAll('[data-banner-card]').forEach(bindCard);
    }

    window.DLLBanners = { init };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => init(document));
    } else {
        init(document);
    }
})();
