// keeps the scroll position when an action reloads the same page (a switch, a button, a window closing)
(function () {
    'use strict';

    var KEY = 'ev-scroll';

    function save() {
        try {
            sessionStorage.setItem(KEY, JSON.stringify({path: window.location.pathname, y: window.scrollY, t: Date.now()}));
        } catch (error) {
            // storage can be off, then the page simply opens at the top
        }
    }

    // forms that post (switch organization, Approve, Start, Save candidate, ...)
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.method && form.method.toLowerCase() === 'post') {
            save();
        }
    }, true);

    // links that open a window or an action on the same page. Menus and page numbers still start at the top
    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href]') : null;
        if (!link || link.target || link.closest('.ad-pager, .tabs, .sidenav, .header-brand, .header-profile')) {
            return;
        }
        var url;
        try {
            url = new URL(link.href, window.location.href);
        } catch (error) {
            return;
        }
        if (url.origin === window.location.origin && url.pathname === window.location.pathname) {
            save();
        }
    }, true);

    // a window closing sends the page back to its list address
    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.addEventListener('close', save);
    });

    function restore() {
        var raw = null;
        try {
            raw = sessionStorage.getItem(KEY);
        } catch (error) {
            return;
        }
        if (!raw) {
            return;
        }
        try {
            sessionStorage.removeItem(KEY);
            var saved = JSON.parse(raw);
            if (saved.path === window.location.pathname && Date.now() - saved.t < 15000) {
                window.scrollTo(0, saved.y);
                window.addEventListener('load', function () { window.scrollTo(0, saved.y); });
            }
        } catch (error) {
            // a broken value is ignored
        }
    }

    restore();
})();
