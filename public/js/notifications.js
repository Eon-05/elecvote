// notification bell: the unread count, the dropdown, Mark as read (FR-20)
// every text is written with textContent, so a message can never run as HTML
(function () {
    'use strict';

    var root = document.querySelector('[data-notifications]');
    if (!root) {
        return;
    }
    var button = document.getElementById('notif-button');
    var panel = document.getElementById('notif-panel');
    var badge = document.getElementById('notif-badge');
    var list = document.getElementById('notif-list');
    var empty = document.getElementById('notif-empty');
    var markAll = document.getElementById('notif-markall');
    var meta = document.querySelector('meta[name="csrf-token"]');
    var token = meta ? meta.getAttribute('content') : '';

    function render(data) {
        var unread = data.unread || 0;
        badge.textContent = unread > 99 ? '99+' : String(unread);
        badge.hidden = unread === 0;
        button.setAttribute('aria-label', unread > 0 ? 'Notifications, ' + unread + ' unread' : 'Notifications');
        markAll.hidden = unread === 0;

        while (list.firstChild) {
            list.removeChild(list.firstChild);
        }
        (data.items || []).forEach(function (item) {
            var li = document.createElement('li');
            var open = document.createElement('button');
            var text = document.createElement('span');
            var time = document.createElement('small');
            open.type = 'button';
            open.className = 'notif-item' + (item.is_read ? '' : ' is-unread');
            text.textContent = item.message;
            time.textContent = item.time;
            open.appendChild(text);
            open.appendChild(time);
            open.addEventListener('click', function () { openItem(item); });
            li.appendChild(open);
            list.appendChild(li);
        });
        empty.hidden = (data.items || []).length > 0;
    }

    function handle(response) {
        if (response.status === 401) {
            window.location.href = '/login';
            return null;
        }
        if (!response.ok) {
            throw new Error('failed');
        }
        return response.json();
    }

    function load() {
        fetch('/api/notifications', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
            .then(handle)
            .then(function (data) { if (data) { render(data); } })
            .catch(function () { /* the next refresh tries again */ });
    }

    function send(body) {
        return fetch('/api/notifications', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': token, 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
            body: body
        }).then(handle);
    }

    function openItem(item) {
        var next = item.link;
        send('action=read&id=' + encodeURIComponent(item.id))
            .then(function (data) { if (data) { render(data); } })
            .catch(function () { /* still follow the link */ })
            .then(function () { if (next) { window.location.href = next; } });
    }

    function setOpen(open) {
        panel.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            load();
        }
    }

    button.addEventListener('click', function () { setOpen(panel.hidden); });
    markAll.addEventListener('click', function () {
        send('action=read_all').then(function (data) { if (data) { render(data); } }).catch(function () {});
    });
    document.addEventListener('click', function (event) {
        if (!panel.hidden && !root.contains(event.target)) {
            setOpen(false);
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !panel.hidden) {
            setOpen(false);
            button.focus();
        }
    });

    load();
    // background refresh. API calls do not keep the session alive, so this never blocks the idle timeout
    window.setInterval(function () {
        if (!document.hidden) {
            load();
        }
    }, 60000);
})();
