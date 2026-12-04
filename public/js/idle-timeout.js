// idle warning for logged-in users: a modal appears 14 minutes after the page loaded and counts down to 15 minutes.
// Stay logged in asks the server for a normal page (that refreshes the idle timer), Log out posts to /logout.
// uses Date.now(), so a laptop that slept wakes at the right moment. No page text comes from outside, everything is textContent
(function () {
    'use strict';

    var WARN_AFTER = 14 * 60 * 1000;
    var LOGOUT_AFTER = 15 * 60 * 1000;
    var startedAt = Date.now();
    var modal = null;
    var countdown = null;
    var stayButton = null;
    var opener = null;

    // the modal styles load only when the warning is built
    function loadStyles() {
        if (document.getElementById('idle-styles')) {
            return;
        }
        var link = document.createElement('link');
        link.id = 'idle-styles';
        link.rel = 'stylesheet';
        link.href = '/css/idle.css';
        document.head.appendChild(link);
    }

    function make(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    function clockIcon() {
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '22');
        svg.setAttribute('height', '22');
        svg.setAttribute('aria-hidden', 'true');
        var circle = document.createElementNS(ns, 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '12');
        circle.setAttribute('r', '9');
        var hands = document.createElementNS(ns, 'path');
        hands.setAttribute('d', 'M12 7v5l3 2');
        svg.appendChild(circle);
        svg.appendChild(hands);
        return svg;
    }

    function logOut() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        var form = document.createElement('form');
        form.method = 'post';
        form.action = '/logout';
        var token = document.createElement('input');
        token.type = 'hidden';
        token.name = 'csrf_token';
        token.value = meta ? meta.getAttribute('content') : '';
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    }

    function hide() {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        document.body.classList.remove('idle-open');
        if (opener && document.body.contains(opener)) {
            opener.focus({ preventScroll: true });
        }
    }

    function stay() {
        stayButton.disabled = true;
        // any normal page request refreshes the server's idle timer
        window.fetch('/privacy-notice', { credentials: 'same-origin', cache: 'no-store' })
            .then(function () {
                startedAt = Date.now();
                hide();
            })
            .catch(function () {
                window.location.reload();
            })
            .then(function () {
                stayButton.disabled = false;
            });
    }

    function build() {
        loadStyles();
        modal = make('div', 'idle-modal');
        modal.setAttribute('role', 'alertdialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'idle-title');
        modal.hidden = true;

        modal.appendChild(make('div', 'idle-backdrop'));
        var box = make('div', 'idle-box');
        var icon = make('span', 'idle-icon');
        icon.appendChild(clockIcon());
        box.appendChild(icon);
        var title = make('h2', 'idle-title', 'Are you still there?');
        title.id = 'idle-title';
        box.appendChild(title);
        box.appendChild(make('p', 'idle-text', 'You have been inactive for a while.'));
        box.appendChild(make('p', 'idle-text', 'For your security, you will be logged out in'));
        countdown = make('p', 'idle-count', '1:00');
        countdown.setAttribute('aria-live', 'polite');
        box.appendChild(countdown);

        var actions = make('div', 'idle-actions');
        var out = make('button', 'idle-btn idle-btn-out', 'Log out');
        out.type = 'button';
        out.addEventListener('click', logOut);
        stayButton = make('button', 'idle-btn idle-btn-stay', 'Stay logged in');
        stayButton.type = 'button';
        stayButton.addEventListener('click', stay);
        actions.appendChild(out);
        actions.appendChild(stayButton);
        box.appendChild(actions);
        modal.appendChild(box);
        document.body.appendChild(modal);

        // keep the focus on the two buttons
        modal.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab') {
                return;
            }
            if (event.shiftKey && document.activeElement === out) {
                event.preventDefault();
                stayButton.focus();
            } else if (!event.shiftKey && document.activeElement === stayButton) {
                event.preventDefault();
                out.focus();
            }
        });
    }

    function show() {
        if (!modal) {
            build();
        }
        if (modal.hidden) {
            opener = document.activeElement;
            modal.hidden = false;
            document.body.classList.add('idle-open');
            stayButton.focus({ preventScroll: true });
        }
    }

    function format(ms) {
        var total = Math.max(0, Math.ceil(ms / 1000));
        var seconds = total % 60;
        return Math.floor(total / 60) + ':' + (seconds < 10 ? '0' : '') + seconds;
    }

    window.setInterval(function () {
        var elapsed = Date.now() - startedAt;
        if (elapsed >= LOGOUT_AFTER) {
            window.location.href = '/login';
        } else if (elapsed >= WARN_AFTER) {
            show();
            countdown.textContent = format(LOGOUT_AFTER - elapsed);
        }
    }, 1000);
}());
