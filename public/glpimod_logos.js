/*
 * glpimod - logos that GLPI writes as <img> instead of CSS (since 1.8.0)
 *
 * Most logos are replaced by css/glpimod_logos.css. A few templates (for example the "About" window,
 * grey variant) use an <img> pointing to public/pics/logos: those are pointed to brand.php here.
 */
(function () {
    'use strict';

    const script = document.currentScript;
    if (!script || !script.src) {
        return;
    }
    const base = script.src.replace(/(public\/)?glpimod_logos\.js(\?.*)?$/, 'brand.php');
    const map = [
        [/logos\/logo-GLPI-250-(black|grey|white)\.png/, 'logo_l'],
        [/logos\/logo-GLPI-100-(black|grey|white)\.png/, 'logo_m'],
        [/logos\/logo-G-100-(black|grey|white)\.png/, 'logo_s'],
    ];

    function run() {
        document.querySelectorAll('img[src*="pics/logos/logo-"]').forEach(function (img) {
            const src = img.getAttribute('src') || '';
            for (const [pattern, resource] of map) {
                const match = src.match(pattern);
                if (match) {
                    img.src = base + '?r=' + resource + '&v=' + match[1];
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
