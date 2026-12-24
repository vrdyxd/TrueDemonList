/**
 * True DemonList — Client-side i18n Helper & Language Switcher
 */
(() => {
    'use strict';

    const CFG = window.DLL_CONFIG || {};

    window.__ = function translate(key, params = {}) {
        const dict = window.DLL_I18N || {};
        let text = Object.prototype.hasOwnProperty.call(dict, key) ? dict[key] : key;
        for (const [k, v] of Object.entries(params)) {
            text = text.replaceAll(`{${k}}`, String(v));
        }
        return text;
    };

    async function switchLocale(locale) {
        const endpoint = CFG.endpoints && CFG.endpoints.setLocale;
        if (!endpoint) {
            const url = new URL(window.location.href);
            url.searchParams.set('lang', locale);
            window.location.href = url.toString();
            return;
        }

        try {
            const resp = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': CFG.csrfToken || '',
                },
                body: JSON.stringify({ locale }),
            });
            if (resp.ok) {
                window.location.reload();
                return;
            }
        } catch {
            // Fallback to query switch
        }

        const url = new URL(window.location.href);
        url.searchParams.set('lang', locale);
        window.location.href = url.toString();
    }

    function bindLanguageControls() {
        document.querySelectorAll('[data-locale-pick]').forEach((el) => {
            el.addEventListener('click', () => {
                const locale = el.getAttribute('data-locale-pick');
                if (locale) switchLocale(locale);
            });
        });

        const select = document.getElementById('dll-locale-select');
        if (select) {
            select.addEventListener('change', () => {
                if (select.value) switchLocale(select.value);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindLanguageControls);
    } else {
        bindLanguageControls();
    }
})();
