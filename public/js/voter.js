(function () {
    'use strict';

    // Voter pages: keep the scroll position when an action reloads the same page, and do not let a field steal the scroll on load
    var KEY = 'elecvoteScroll';

    function save(target) {
        try {
            var url = new URL(target, window.location.href);
            sessionStorage.setItem(KEY, JSON.stringify({ from: window.location.pathname, to: url.pathname, y: window.scrollY, t: Date.now() }));
        } catch (error) {
            // storage can be off, nothing to do
        }
    }

    document.addEventListener('click', function (event) {
        var link = event.target.closest ? event.target.closest('a[href]') : null;
        if (link && link.getAttribute('href').charAt(0) !== '#' && !link.target) {
            save(link.href);
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.tagName === 'FORM') {
            save(form.getAttribute('action') || window.location.href);
        }
    }, true);

    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }

    var saved = null;
    try {
        saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
        sessionStorage.removeItem(KEY);
    } catch (error) {
        saved = null;
    }

    var wanted = 0;
    if (saved && saved.from === window.location.pathname && saved.to === window.location.pathname && Date.now() - saved.t < 15000) {
        wanted = saved.y || 0;
    }

    var moved = false;

    function place() {
        if (wanted > 0 || moved) {
            window.scrollTo(0, wanted);
        }
    }

    // the change password form must not take focus (and the scroll) when Settings opens
    function releaseFocus() {
        var active = document.activeElement;
        if (active && active !== document.body && active.closest && active.closest('#change-form') && !window.elecvoteTyped) {
            active.blur();
            moved = true;
        }
        place();
    }

    document.addEventListener('keydown', function () {
        window.elecvoteTyped = true;
    });
    document.addEventListener('pointerdown', function () {
        window.elecvoteTyped = true;
    });

    releaseFocus();
    window.addEventListener('DOMContentLoaded', releaseFocus);
    window.addEventListener('load', function () {
        releaseFocus();
        window.setTimeout(releaseFocus, 60);
        window.setTimeout(releaseFocus, 250);
    });
})();
