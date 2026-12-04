(function () {
    'use strict';

    // Tap for details opens the candidate window. Select candidate ticks that candidate and closes it
    document.querySelectorAll('[data-dialog-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = document.getElementById(button.getAttribute('data-dialog-open'));
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('dialog [data-dialog-close]').forEach(function (button) {
        button.addEventListener('click', function () {
            button.closest('dialog').close();
        });
    });

    document.querySelectorAll('dialog').forEach(function (dialog) {
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // stop a double click on Confirm vote
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            window.setTimeout(function () {
                form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                    button.disabled = true;
                });
            }, 0);
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                    button.disabled = false;
                });
            }
        });
    });

    var count = document.getElementById('vote-count');

    function updateCount() {
        if (!count) {
            return;
        }
        var total = parseInt(count.getAttribute('data-total'), 10) || 0;
        var chosen = document.querySelectorAll('input.vote-radio:checked').length;
        count.textContent = chosen + ' of ' + total + ' positions selected. Tap a candidate to see details.';
    }

    document.querySelectorAll('[data-select-radio]').forEach(function (button) {
        button.addEventListener('click', function () {
            var radio = document.getElementById(button.getAttribute('data-select-radio'));
            if (radio) {
                radio.checked = true;
                updateCount();
            }
            button.closest('dialog').close();
        });
    });

    document.querySelectorAll('input.vote-radio').forEach(function (radio) {
        radio.addEventListener('change', updateCount);
    });
})();
