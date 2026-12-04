/*
 * glpimod - custom favicon (since 1.8.0)
 *
 * GLPI files (public/pics/favicon.ico) are no longer overwritten: the favicon link points to brand.php,
 * next to this script (same URL rule as login_video.js).
 */
(function () {
    'use strict';

    const script = document.currentScript;
    if (!script || !script.src) {
        return;
    }
    const href = script.src.replace(/(public\/)?glpimod_favicon\.js(\?.*)?$/, 'brand.php') + '?r=favicon';

    function run() {
        const links = document.querySelectorAll('link[rel~="icon"]');
        if (links.length === 0) {
            const link = document.createElement('link');
            link.rel = 'shortcut icon';
            link.type = 'image/x-icon';
            link.href = href;
            document.head.appendChild(link);
            return;
        }
        links.forEach(function (link) {
            link.href = href;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
