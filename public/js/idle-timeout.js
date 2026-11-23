// idle warning on pages after log-in: one minute before the 15-minute timeout (SR-6, VIII.3)
(function () {
    'use strict';

    var IDLE_MS = 15 * 60 * 1000;
    var WARN_MS = 60 * 1000;

    var deadline = Date.now() + IDLE_MS;
    var box = null;
    var countdown = null;

    function buildBox() {
        box = document.createElement('div');
        box.className = 'idle-warning';
        box.setAttribute('role', 'alertdialog');
        box.setAttribute('aria-labelledby', 'idle-title');

        var title = document.createElement('h2');
        title.id = 'idle-title';
        title.textContent = 'Still there?';

        var text = document.createElement('p');
        text.appendChild(document.createTextNode('You will be logged out in '));
        countdown = document.createElement('strong');
        text.appendChild(countdown);
        text.appendChild(document.createTextNode(' because of no activity.'));

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-primary btn-sm';
        button.textContent = 'Stay logged in';
        button.addEventListener('click', stay);

        box.appendChild(title);
        box.appendChild(text);
        box.appendChild(button);
        document.body.appendChild(box);
        button.focus();
    }

    // any normal page request resets the server's idle timer, so ask for a small public page
    function stay() {
        fetch('/privacy-notice', { credentials: 'same-origin', cache: 'no-store' })
            .then(function () {
                deadline = Date.now() + IDLE_MS;
                if (box !== null) {
                    box.remove();
                    box = null;
                }
            })
            .catch(function () {
                // no connection: leave the warning up so the user sees the time running out
            });
    }

    // the clock is checked against the real time, so a sleeping laptop wakes up at the right moment
    window.setInterval(function () {
        var left = deadline - Date.now();

        if (left <= 0) {
            // the server ends the session on this request and shows the message on the log-in page
            window.location.href = '/login';
            return;
        }
        if (left <= WARN_MS) {
            if (box === null) {
                buildBox();
            }
            countdown.textContent = Math.ceil(left / 1000) + ' seconds';
        }
    }, 1000);
}());
