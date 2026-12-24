/**
 * True DemonList — Interactive World Map SVG with Blue Points Heatmap
 * Self-contained Equirectangular country polygons (0 external CDN dependencies,
 * InfinityFree-friendly). Deeper blue = higher cumulative country list points.
 */
(() => {
    'use strict';

    // Simplified Equirectangular polygons (lon/lat projected into 1000x500 viewBox)
    // x = (lon + 180) / 360 * 1000, y = (90 - lat) / 180 * 500
    const COUNTRIES = [
        { iso: 'CA', name: 'Canada', pts: [[110,60],[160,55],[240,60],[310,80],[340,115],[315,125],[270,118],[230,115],[155,115],[135,95]] },
        { iso: 'US', name: 'United States', pts: [[155,115],[275,115],[312,126],[300,152],[280,168],[252,170],[238,180],[215,165],[175,158],[152,140]] },
        { iso: 'MX', name: 'Mexico', pts: [[175,158],[215,165],[235,180],[245,198],[228,205],[208,195],[190,178]] },
        { iso: 'CO', name: 'Colombia', pts: [[282,218],[300,218],[304,242],[288,248],[278,236]] },
        { iso: 'VE', name: 'Venezuela', pts: [[300,218],[328,220],[325,238],[303,238]] },
        { iso: 'EC', name: 'Ecuador', pts: [[274,242],[288,244],[286,256],[272,254]] },
        { iso: 'PE', name: 'Peru', pts: [[274,254],[294,254],[306,288],[296,298],[278,278]] },
        { iso: 'BR', name: 'Brazil', pts: [[302,238],[335,238],[388,262],[392,290],[368,324],[342,336],[324,312],[306,288],[294,254]] },
        { iso: 'CL', name: 'Chile', pts: [[296,298],[305,302],[300,390],[292,386],[294,335]] },
        { iso: 'AR', name: 'Argentina', pts: [[305,302],[338,312],[336,348],[318,386],[300,390],[302,340]] },

        { iso: 'GB', name: 'United Kingdom', pts: [[482,88],[494,88],[498,108],[482,110]] },
        { iso: 'IE', name: 'Ireland', pts: [[470,96],[480,96],[480,108],[470,108]] },
        { iso: 'PT', name: 'Portugal', pts: [[472,130],[479,130],[479,146],[472,146]] },
        { iso: 'ES', name: 'Spain', pts: [[479,128],[506,128],[504,148],[479,148]] },
        { iso: 'FR', name: 'France', pts: [[486,110],[514,112],[518,132],[494,134],[486,122]] },
        { iso: 'BE', name: 'Belgium', pts: [[506,105],[515,105],[515,112],[506,112]] },
        { iso: 'NL', name: 'Netherlands', pts: [[508,98],[518,98],[518,105],[508,105]] },
        { iso: 'DE', name: 'Germany', pts: [[516,96],[538,96],[538,117],[516,117]] },
        { iso: 'CH', name: 'Switzerland', pts: [[516,117],[528,117],[528,124],[516,124]] },
        { iso: 'AT', name: 'Austria', pts: [[528,116],[546,116],[546,124],[528,124]] },
        { iso: 'IT', name: 'Italy', pts: [[518,124],[536,124],[548,146],[538,152],[524,134]] },
        { iso: 'DK', name: 'Denmark', pts: [[522,86],[534,86],[534,95],[522,95]] },
        { iso: 'NO', name: 'Norway', pts: [[514,56],[534,54],[530,84],[514,84]] },
        { iso: 'SE', name: 'Sweden', pts: [[534,56],[552,56],[548,88],[534,86]] },
        { iso: 'FI', name: 'Finland', pts: [[554,54],[574,56],[572,84],[554,84]] },
        { iso: 'PL', name: 'Poland', pts: [[538,96],[564,96],[564,113],[538,113]] },
        { iso: 'CZ', name: 'Czechia', pts: [[534,110],[550,110],[550,117],[534,117]] },
        { iso: 'SK', name: 'Slovakia', pts: [[550,112],[564,112],[564,118],[550,118]] },
        { iso: 'HU', name: 'Hungary', pts: [[546,118],[564,118],[564,126],[546,126]] },
        { iso: 'RO', name: 'Romania', pts: [[562,118],[584,118],[582,130],[562,130]] },
        { iso: 'BG', name: 'Bulgaria', pts: [[562,130],[580,130],[580,138],[562,138]] },
        { iso: 'GR', name: 'Greece', pts: [[556,138],[574,138],[572,152],[556,150]] },
        { iso: 'BY', name: 'Belarus', pts: [[564,92],[586,92],[586,106],[564,106]] },
        { iso: 'UA', name: 'Ukraine', pts: [[564,106],[608,106],[606,124],[564,120]] },
        { iso: 'RU', name: 'Russia', pts: [[576,48],[680,44],[820,46],[930,62],[910,98],[840,104],[790,116],[715,108],[635,106],[586,106],[586,88],[576,74]] },
        { iso: 'TR', name: 'Turkey', pts: [[574,138],[624,138],[624,152],[574,152]] },

        { iso: 'MA', name: 'Morocco', pts: [[470,158],[496,158],[492,176],[466,178]] },
        { iso: 'EG', name: 'Egypt', pts: [[570,164],[598,164],[598,190],[570,190]] },
        { iso: 'NG', name: 'Nigeria', pts: [[508,214],[538,214],[538,238],[508,238]] },
        { iso: 'ZA', name: 'South Africa', pts: [[546,312],[590,312],[582,348],[552,348]] },

        { iso: 'IL', name: 'Israel', pts: [[594,162],[600,162],[600,174],[594,174]] },
        { iso: 'SA', name: 'Saudi Arabia', pts: [[602,168],[644,176],[648,208],[614,212],[598,188]] },
        { iso: 'AE', name: 'United Arab Emirates', pts: [[644,180],[658,180],[658,192],[644,192]] },
        { iso: 'KZ', name: 'Kazakhstan', pts: [[630,106],[726,108],[724,134],[634,132]] },
        { iso: 'UZ', name: 'Uzbekistan', pts: [[656,132],[694,132],[694,146],[656,146]] },
        { iso: 'PK', name: 'Pakistan', pts: [[676,156],[708,156],[702,188],[672,182]] },
        { iso: 'IN', name: 'India', pts: [[702,158],[746,166],[744,196],[722,232],[702,196]] },
        { iso: 'MN', name: 'Mongolia', pts: [[744,110],[824,112],[820,132],[744,130]] },
        { iso: 'CN', name: 'China', pts: [[718,128],[842,120],[862,152],[846,192],[786,194],[738,170]] },
        { iso: 'KR', name: 'South Korea', pts: [[848,144],[862,144],[862,160],[848,160]] },
        { iso: 'JP', name: 'Japan', pts: [[874,132],[898,124],[902,148],[878,166],[868,158]] },
        { iso: 'TW', name: 'Taiwan', pts: [[834,184],[843,184],[843,196],[834,196]] },
        { iso: 'TH', name: 'Thailand', pts: [[772,198],[792,198],[792,230],[776,230]] },
        { iso: 'VN', name: 'Vietnam', pts: [[794,194],[808,200],[808,230],[796,228]] },
        { iso: 'MY', name: 'Malaysia', pts: [[776,234],[818,236],[818,248],[776,246]] },
        { iso: 'ID', name: 'Indonesia', pts: [[768,252],[868,256],[866,274],[768,268]] },
        { iso: 'PH', name: 'Philippines', pts: [[834,200],[852,204],[852,234],[834,230]] },

        { iso: 'AU', name: 'Australia', pts: [[818,286],[914,284],[928,334],[894,364],[820,348],[810,318]] },
        { iso: 'NZ', name: 'New Zealand', pts: [[948,354],[972,346],[978,376],[952,386]] },
    ];

    function esc(val) {
        return String(val ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function blueHeatColor(points, maxPoints) {
        if (!points || points <= 0 || !maxPoints || maxPoints <= 0) {
            return null;
        }
        // Logarithmic normalization so mid-tier countries remain clearly visible
        const ratio = Math.min(1, Math.max(0, Math.log1p(points) / Math.log1p(maxPoints)));
        // Interpolate sky-blue (#bfdbfe) -> vibrant blue (#3b82f6) -> deep navy (#1e3a8a)
        const stops = [
            [191, 219, 254], // #bfdbfe
            [96, 165, 250],  // #60a5fa
            [37, 99, 235],   // #2563eb
            [30, 58, 138],   // #1e3a8a
        ];
        const scaled = ratio * (stops.length - 1);
        const idx = Math.min(stops.length - 2, Math.floor(scaled));
        const frac = scaled - idx;
        const c0 = stops[idx];
        const c1 = stops[idx + 1];
        const r = Math.round(c0[0] + (c1[0] - c0[0]) * frac);
        const g = Math.round(c0[1] + (c1[1] - c0[1]) * frac);
        const b = Math.round(c0[2] + (c1[2] - c0[2]) * frac);
        return `rgb(${r}, ${g}, ${b})`;
    }

    function initWorldMap() {
        const shell = document.getElementById('dll-world-map-shell');
        const svg = document.getElementById('dll-world-map-svg');
        const tooltip = document.getElementById('dll-map-tooltip');
        const detailBox = document.getElementById('dll-country-detail');
        if (!shell || !svg) return;

        const dataPayload = window.DLL_COUNTRIES_DATA || { items: [], max_points: 0 };
        const byIso = new Map();
        for (const item of dataPayload.items || []) {
            if (item.country_code) byIso.set(String(item.country_code).toUpperCase(), item);
        }
        const maxPts = Number(dataPayload.max_points || 0);

        const NS = 'http://www.w3.org/2000/svg';
        const g = document.createElementNS(NS, 'g');
        svg.innerHTML = '';

        // Subtle graticule background lines
        for (let y = 100; y <= 400; y += 100) {
            const line = document.createElementNS(NS, 'line');
            line.setAttribute('x1', '0');
            line.setAttribute('x2', '1000');
            line.setAttribute('y1', String(y));
            line.setAttribute('y2', String(y));
            line.setAttribute('stroke', 'var(--card-border)');
            line.setAttribute('stroke-dasharray', '4 6');
            line.setAttribute('opacity', '0.45');
            g.appendChild(line);
        }

        function selectCountry(iso, fallbackName) {
            svg.querySelectorAll('.dll-map-country.is-selected').forEach((el) => el.classList.remove('is-selected'));
            const el = svg.querySelector(`.dll-map-country[data-iso="${iso}"]`);
            if (el) el.classList.add('is-selected');

            if (!detailBox) return;
            const info = byIso.get(iso);
            if (!info) {
                detailBox.innerHTML = `<div class="dll-card" style="margin-bottom:16px;"><strong>${esc(fallbackName || iso)}</strong><p class="dll-muted" style="margin:6px 0 0;">0.00 pts · 0 players</p></div>`;
                return;
            }

            const demoSuffix = window.location.search.includes('demo=1') ? '&demo=1' : '';
            const playersHtml = (info.top_players || []).map((p) => {
                const clan = p.clan_tag ? `<span class="dll-clan-tag">[${esc(p.clan_tag)}]</span>` : '';
                return `<li class="dll-kv-item"><span>#${Number(p.world_rank)} ${clan}<strong>${esc(p.display_name)}</strong></span><strong style="color:var(--accent);">${Number(p.points).toFixed(2)} pts</strong></li>`;
            }).join('');

            const filterLabel = typeof window.__ === 'function'
                ? window.__('stats.country_filter_players', { country: info.country_name })
                : `Filter Players: ${info.country_name}`;

            detailBox.innerHTML = `
                <div class="dll-card" style="margin-bottom:18px;">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                        <div>
                            <h3 style="margin:0;">${esc(info.flag || '')} ${esc(info.country_name)} (#${Number(info.rank)})</h3>
                            <p class="dll-muted" style="margin:4px 0 0;">${Number(info.total_points).toFixed(2)} pts · ${Number(info.player_count)} players</p>
                        </div>
                        <a class="dll-btn dll-btn-primary dll-btn-sm" href="?tab=players&country=${encodeURIComponent(info.country_code)}${demoSuffix}">${esc(filterLabel)} →</a>
                    </div>
                    ${playersHtml ? `<ul class="dll-kv-list">${playersHtml}</ul>` : ''}
                </div>`;
        }

        for (const c of COUNTRIES) {
            const poly = document.createElementNS(NS, 'polygon');
            poly.setAttribute('points', c.pts.map((p) => p.join(',')).join(' '));
            poly.setAttribute('class', 'dll-map-country');
            poly.setAttribute('data-iso', c.iso);

            const info = byIso.get(c.iso);
            const fill = info ? blueHeatColor(Number(info.total_points), maxPts) : null;
            poly.style.fill = fill || 'var(--card-bg)';

            poly.addEventListener('mouseenter', (ev) => {
                if (!tooltip) return;
                const label = info
                    ? `${esc(info.flag || '')} <strong>${esc(info.country_name)}</strong> · ${Number(info.total_points).toFixed(2)} pts · ${Number(info.player_count)} players`
                    : `<strong>${esc(c.name)}</strong> · 0.00 pts`;
                tooltip.innerHTML = label;
                tooltip.classList.add('is-visible');
                positionTooltip(ev);
            });
            poly.addEventListener('mousemove', positionTooltip);
            poly.addEventListener('mouseleave', () => {
                if (tooltip) tooltip.classList.remove('is-visible');
            });
            poly.addEventListener('click', () => selectCountry(c.iso, c.name));
            g.appendChild(poly);
        }

        svg.appendChild(g);

        function positionTooltip(ev) {
            if (!tooltip) return;
            const rect = shell.getBoundingClientRect();
            const x = Math.min(rect.width - 210, Math.max(8, ev.clientX - rect.left + 12));
            const y = Math.max(8, ev.clientY - rect.top - 42);
            tooltip.style.left = `${x}px`;
            tooltip.style.top = `${y}px`;
        }

        // Zoom Controls
        let zoom = 1;
        const applyZoom = () => { svg.style.transform = `scale(${zoom})`; };
        const zIn = document.getElementById('dll-map-zoom-in');
        const zOut = document.getElementById('dll-map-zoom-out');
        const zReset = document.getElementById('dll-map-zoom-reset');
        if (zIn) zIn.addEventListener('click', () => { zoom = Math.min(3, +(zoom + 0.35).toFixed(2)); applyZoom(); });
        if (zOut) zOut.addEventListener('click', () => { zoom = Math.max(1, +(zoom - 0.35).toFixed(2)); applyZoom(); });
        if (zReset) zReset.addEventListener('click', () => { zoom = 1; applyZoom(); });

        // HD World Map (180+ countries GeoJSON) — loaded automatically by default!
        const hdBtn = document.getElementById('dll-map-hd-toggle');
        let hdLoaded = false;
        async function loadHdMap(silent = false) {
            if (hdLoaded) return;
            if (hdBtn) { hdBtn.disabled = true; hdBtn.textContent = '...'; }
            try {
                const resp = await fetch('https://raw.githubusercontent.com/johan/world.geo.json/master/countries.geo.json');
                const geo = await resp.json();
                if (geo && Array.isArray(geo.features)) {
                    const iso3To2 = { USA:'US', CAN:'CA', MEX:'MX', BRA:'BR', ARG:'AR', CHL:'CL', COL:'CO', PER:'PE', GBR:'GB', FRA:'FR', DEU:'DE', ESP:'ES', ITA:'IT', POL:'PL', UKR:'UA', RUS:'RU', BLR:'BY', KAZ:'KZ', SWE:'SE', NOR:'NO', FIN:'FI', NLD:'NL', BEL:'BE', CZE:'CZ', AUT:'AT', CHE:'CH', PRT:'PT', ROU:'RO', TUR:'TR', JPN:'JP', KOR:'KR', CHN:'CN', IND:'IN', IDN:'ID', PHL:'PH', THA:'TH', VNM:'VN', AUS:'AU', NZL:'NZ', ZAF:'ZA', EGY:'EG', SAU:'SA', ISR:'IL', ARE:'AE', SGP:'SG', MYS:'MY' };
                    const proj = (lon, lat) => [((lon + 180) / 360) * 1000, ((90 - lat) / 180) * 500];
                    const ringToD = (ring) => ring.map((pt, i) => {
                        const [x, y] = proj(pt[0], pt[1]);
                        return (i === 0 ? 'M' : 'L') + x.toFixed(1) + ',' + y.toFixed(1);
                    }).join('') + 'Z';

                    const hdGroup = document.createElementNS(NS, 'g');
                    for (const feat of geo.features) {
                        const iso2 = iso3To2[feat.id] || (feat.properties && feat.properties.iso_a2) || '';
                        const cName = (feat.properties && feat.properties.name) || feat.id || '';
                        const stat = iso2 ? byIso.get(iso2) : null;
                        const fill = (stat ? blueHeatColor(Number(stat.total_points || 0), maxPts) : null) || 'var(--card-bg)';
                        const geom = feat.geometry || {};
                        const polys = geom.type === 'Polygon' ? [geom.coordinates] : (geom.type === 'MultiPolygon' ? geom.coordinates : []);
                        const dStr = polys.map((poly) => poly.map(ringToD).join(' ')).join(' ');
                        if (!dStr) continue;
                        const pathEl = document.createElementNS(NS, 'path');
                        pathEl.setAttribute('d', dStr);
                        pathEl.setAttribute('fill', fill);
                        pathEl.setAttribute('class', 'dll-map-country');
                        if (iso2) pathEl.setAttribute('data-iso', iso2);
                        pathEl.addEventListener('mouseenter', (ev) => {
                            if (!tooltip) return;
                            tooltip.innerHTML = stat
                                ? `<strong>${esc(stat.country_name || cName)}</strong><br>${esc(Number(stat.total_points || 0).toFixed(2))} pts · ${Number(stat.player_count || 0)} players`
                                : `<strong>${esc(cName)}</strong> · 0.00 pts`;
                            tooltip.classList.add('is-visible');
                            positionTooltip(ev);
                        });
                        pathEl.addEventListener('mousemove', positionTooltip);
                        pathEl.addEventListener('mouseleave', () => { if (tooltip) tooltip.classList.remove('is-visible'); });
                        if (iso2) pathEl.addEventListener('click', () => selectCountry(iso2, cName));
                        hdGroup.appendChild(pathEl);
                    }
                    svg.innerHTML = '';
                    svg.appendChild(hdGroup);
                    hdLoaded = true;
                    if (hdBtn) hdBtn.textContent = 'HD';
                    if (!silent && window.DLLToast) window.DLLToast('Loaded HD World Map (180+ countries)', 'success');
                    return;
                }
            } catch {}
            if (hdBtn) { hdBtn.textContent = 'HD'; hdBtn.disabled = false; }
            if (!silent && window.DLLToast) window.DLLToast('Could not reach HD GeoJSON CDN — keeping built-in map.', 'error');
        }
        if (hdBtn) {
            hdBtn.addEventListener('click', () => loadHdMap(false));
        }
        loadHdMap(true);

        // Clicking country rows in the Countries table highlights on map
        document.querySelectorAll('[data-country-row]').forEach((row) => {
            row.addEventListener('click', () => {
                const iso = row.getAttribute('data-country-row');
                const name = row.getAttribute('data-country-name') || iso;
                if (iso) {
                    selectCountry(iso, name);
                    shell.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWorldMap);
    } else {
        initWorldMap();
    }
})();
