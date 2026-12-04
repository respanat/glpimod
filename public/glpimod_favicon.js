/*
 * glpimod - custom favicon (since 1.8.0, fixed in 1.8.1)
 *
 * GLPI files (public/pics/favicon.ico) are no longer overwritten: the favicon link points to brand.php,
 * next to this script. On the login page (body.welcome-anonymous) the icon is loaded through AJAX and used
 * as a blob: URL, so SSO plugins such as samlsso do not keep the request as the page to open after login.
 */
(function () {
    'use strict';

    const script = document.currentScript;
    if (!script || !script.src) {
        return;
    }
    const href = new URL(script.src.replace(/(public\/)?glpimod_favicon\.js(\?.*)?$/, 'brand.php'), document.baseURI).href + '?r=favicon';

    function apply(value) {
        if (!value) return;
        const links = document.querySelectorAll('link[rel~="icon"]');
        if (links.length === 0) {
            const link = document.createElement('link');
            link.rel = 'shortcut icon';
            link.type = 'image/x-icon';
            link.href = value;
            document.head.appendChild(link);
            return;
        }
        links.forEach(function (link) {
            link.href = value;
        });
    }

    function run() {
        const anonymous = !!(document.body && document.body.classList.contains('welcome-anonymous'));
        if (!anonymous || !window.fetch) {
            apply(href);
            return;
        }
        fetch(href, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
            .then(function (r) { return r.ok ? r.blob() : null; })
            .then(function (blob) { apply(blob ? URL.createObjectURL(blob) : null); })
            .catch(function () {});
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
})();
