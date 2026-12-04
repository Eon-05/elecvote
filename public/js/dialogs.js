(function () {
    'use strict';

    // windows the server draws open (apply form, files list): show them as real modals
    document.querySelectorAll('dialog[data-autoopen]').forEach(function (dialog) {
        if (typeof dialog.showModal !== 'function') {
            return;
        }
        var back = dialog.getAttribute('data-close-href');
        dialog.removeAttribute('open');
        dialog.showModal();
        // Esc and a click outside go back to the list, like the Cancel link
        dialog.addEventListener('close', function () {
            if (back) {
                window.location.href = back;
            }
        });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    // the Switch organization list sends its form when the choice changes
    document.querySelectorAll('select[data-switch-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.requestSubmit();
            }
        });
    });

    // stop double clicks on forms that save something
    function unlock(form) {
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.disabled = false;
        });
    }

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
                unlock(form);
            }
        });
    });

    // file inputs: check type, size, and count before the upload starts (the server checks again)
    document.querySelectorAll('input[type="file"][data-max]').forEach(function (input) {
        var max = parseInt(input.getAttribute('data-max'), 10);
        var types = (input.getAttribute('data-types') || '').split(',');
        var count = parseInt(input.getAttribute('data-count') || '0', 10);
        var box = document.getElementById('error-' + input.id);

        input.addEventListener('change', function () {
            var message = '';
            if (count > 0 && input.files.length > count) {
                message = input.getAttribute('data-count-message') || '';
            }
            Array.prototype.forEach.call(input.files, function (file) {
                if (!message && (file.size > max || types.indexOf(file.type) === -1)) {
                    message = input.getAttribute('data-message') || 'This file cannot be used.';
                }
            });
            if (message) {
                input.value = '';
            }
            if (box) {
                box.textContent = message;
            }
            input.classList.toggle('is-invalid', message !== '');
        });
    });

    // a file input with data-file-text shows the chosen file name(s) in that element, and the first text again when the choice is cleared
    document.querySelectorAll('input[type="file"][data-file-text]').forEach(function (input) {
        var target = document.getElementById(input.getAttribute('data-file-text'));
        if (!target) {
            return;
        }
        var first = target.textContent;
        input.addEventListener('change', function () {
            var files = input.files || [];
            if (files.length === 0) {
                target.textContent = first;
            } else if (files.length === 1) {
                target.textContent = files[0].name;
            } else {
                target.textContent = files.length + ' files selected';
            }
        });
    });

    // Voter Settings: the strength text reads "Strength: Medium" (wireframe)
    var strengthLabel = document.getElementById('strength-label');
    if (strengthLabel && document.body.classList.contains('theme-voter')) {
        var fixStrength = function () {
            var text = strengthLabel.textContent.trim();
            if (text !== '' && text.indexOf('Strength') !== 0) {
                strengthLabel.textContent = 'Strength: ' + text;
            }
        };
        new MutationObserver(fixStrength).observe(strengthLabel, { childList: true, characterData: true, subtree: true });
        fixStrength();
    }
})();
