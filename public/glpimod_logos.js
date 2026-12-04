/*
 * glpimod - custom logos (since 1.8.0, rewritten in 1.8.1)
 *
 * GLPI 12 draws its logos from CSS variables (--glpi-logo-*, css/includes/_base.scss). They are overridden
 * here, from JavaScript, with ABSOLUTE URLs: a relative url() inside a CSS variable is resolved against the
 * stylesheet that uses the variable (GLPI's css_glpi.min.css), not the one that defines it, which made the
 * browser ask for /brand.php instead of /plugins/glpimod/brand.php (1.8.0).
 *
 * On the login page (body.welcome-anonymous) the images are downloaded as AJAX requests and shown from
 * blob: URLs, so SSO plugins such as samlsso do not take a logo request as the page to open after login.
 *
 * A few templates (for example the "About" window) use an <img> pointing to public/pics/logos: those are
 * pointed to brand.php too.
 */
(function () {
    'use strict';

    const script = document.currentScript;
    if (!script || !script.src) {
        return;
    }
    // absolute URL of public/brand.php, next to this script (same rule as login_video.js)
    const base = new URL(script.src.replace(/(public\/)?glpimod_logos\.js(\?.*)?$/, 'brand.php'), document.baseURI).href;
    const url = function (resource, variant) {
        return base + '?r=' + resource + (variant ? '&v=' + variant : '');
    };

    const VARIABLES = {
        '--glpi-logo-light': ['logo_m', 'white'],
        '--glpi-logo-light-reduced': ['logo_s', 'white'],
        '--glpi-logo-dark': ['logo_m', 'black'],
        '--glpi-logo-dark-reduced': ['logo_s', 'black'],
        '--glpi-logo-dark-login': ['logo_l', 'black'],
        '--glpi-logo-light-login': ['logo_l', 'white'],
    };
    const IMAGES = [
        [/logos\/logo-GLPI-250-(black|grey|white)\.png/, 'logo_l'],
        [/logos\/logo-GLPI-100-(black|grey|white)\.png/, 'logo_m'],
        [/logos\/logo-G-100-(black|grey|white)\.png/, 'logo_s'],
    ];

    /** Resolves to the URL to use: direct URL, or a blob: URL loaded through AJAX on the login page */
    function source(resource, variant, anonymous) {
        const direct = url(resource, variant);
        if (!anonymous || !window.fetch) {
            return Promise.resolve(direct);
        }
        return fetch(direct, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.ok ? r.blob() : null; })
            .then(function (blob) { return blob ? URL.createObjectURL(blob) : null; })
            .catch(function () { return null; });
    }

    function setVariable(name, value) {
        if (value) {
            document.documentElement.style.setProperty(name, 'url("' + value + '")', 'important');
        }
    }

    function run() {
        const anonymous = !!(document.body && document.body.classList.contains('welcome-anonymous'));
        const cache = {};
        const get = function (resource, variant) {
            const key = resource + ':' + variant;
            if (!cache[key]) cache[key] = source(resource, variant, anonymous);
            return cache[key];
        };

        // CSS variables (on the login page only the login logos are needed)
        Object.keys(VARIABLES).forEach(function (name) {
            if (anonymous && name.indexOf('-login') < 0) return;
            const def = VARIABLES[name];
            get(def[0], def[1]).then(function (value) { setVariable(name, value); });
        });

        if (!anonymous) {
            // dashboards (standalone, fullscreen and embedded views) use a fixed image instead of the variables
            const style = document.createElement('style');
            style.textContent =
                '.glpi_logo{background-image:url("' + url('logo_m', 'black') + '") !important;}' +
                '.fullscreen .glpi_logo,.embed .glpi_logo{background-image:url("' + url('logo_m', 'white') + '") !important;}';
            document.head.appendChild(style);
        }

        // logos written as <img>
        document.querySelectorAll('img[src*="pics/logos/logo-"]').forEach(function (img) {
            const src = img.getAttribute('src') || '';
            for (const [pattern, resource] of IMAGES) {
                const match = src.match(pattern);
                if (match) {
                    get(resource, match[1]).then(function (value) { if (value) img.src = value; });
                    break;
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
