// forgot password pages: lockout countdown, CAPTCHA refresh, and small checks
(function () {
    'use strict';

    var form = document.getElementById('forgot-form') || document.getElementById('answers-form');
    if (!form) {
        return;
    }

    var submitButton = document.getElementById('forgot-submit');
    var lockAlert = document.getElementById('lock-alert');
    var lockTime = document.getElementById('lock-time');
    var lockSeconds = parseInt(form.getAttribute('data-lock-seconds'), 10) || 0;
    var submitting = false;
    var answerPattern = new RegExp('^\\p{L}+( \\p{L}+)*$', 'u');

    // the fields this page has
    var names = [];
    Array.prototype.forEach.call(form.elements, function (field) {
        if (/^(username|captcha|answer_\d+(_again)?)$/.test(field.name)) {
            names.push(field.name);
        }
    });

    // 45s or 2m 05s, same as format_wait() in php/core/lockout.php
    function formatWait(seconds) {
        if (seconds < 60) {
            return seconds + 's';
        }
        var rest = seconds % 60;
        return Math.floor(seconds / 60) + 'm ' + (rest < 10 ? '0' : '') + rest + 's';
    }

    function focusFirstEmpty() {
        for (var i = 0; i < names.length; i++) {
            if (form.elements[names[i]].value === '') {
                form.elements[names[i]].focus();
                return;
            }
        }
        form.elements[names[0]].focus();
    }

    // the server already refuses the attempt while locked. This only shows the time and keeps the button off
    if (lockSeconds > 0 && lockAlert && lockTime) {
        var deadline = Date.now() + lockSeconds * 1000;
        submitButton.disabled = true;

        var timer = window.setInterval(function () {
            var left = Math.ceil((deadline - Date.now()) / 1000);
            if (left > 0) {
                lockTime.textContent = formatWait(left);
                return;
            }
            window.clearInterval(timer);
            lockAlert.hidden = true;
            submitButton.disabled = false;
            focusFirstEmpty();
        }, 500);
    }

    function showError(name, message) {
        var box = document.getElementById('error-' + name);
        var input = form.elements[name];
        box.textContent = message;
        input.classList.toggle('is-invalid', message !== '');
        if (message !== '') {
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    }

    function normal(value) {
        return value.trim().toLowerCase();
    }

    // the same wording as the server
    function problem(name) {
        var value = form.elements[name].value;

        if (name === 'username') {
            return value.trim() === '' ? 'Enter your username.' : '';
        }
        if (name === 'captcha') {
            return value.trim() === '' ? 'Enter the CAPTCHA text.' : '';
        }
        if (/_again$/.test(name)) {
            if (value.trim() === '') {
                return 'Re-enter your answer.';
            }
            var first = form.elements[name.replace('_again', '')].value;
            return normal(value) === normal(first) ? '' : 'The two answers do not match.';
        }
        if (value.trim() === '') {
            return 'Please answer this security question.';
        }
        return answerPattern.test(value.trim()) ? '' : 'Answer must use letters and spaces only. Spell out any numbers.';
    }

    names.forEach(function (name) {
        form.elements[name].addEventListener('input', function () {
            showError(name, '');
            // changing the first answer clears the message under its re-entry
            if (form.elements[name + '_again']) {
                showError(name + '_again', '');
            }
        });
    });

    form.addEventListener('submit', function (event) {
        var firstBad = null;
        names.forEach(function (name) {
            var message = problem(name);
            showError(name, message);
            if (message !== '' && firstBad === null) {
                firstBad = name;
            }
        });

        if (firstBad !== null) {
            event.preventDefault();
            form.elements[firstBad].focus();
            return;
        }

        // stops double clicks while the page loads
        submitting = true;
        submitButton.disabled = true;
        submitButton.classList.add('is-loading');
        submitButton.textContent = 'Checking...';
    });

    // new CAPTCHA image (step 1 only)
    var captchaImage = document.getElementById('captcha-image');
    var captchaRefresh = document.getElementById('captcha-refresh');
    if (captchaImage && captchaRefresh) {
        captchaRefresh.addEventListener('click', function () {
            captchaImage.src = '/captcha?t=' + Date.now();
            form.elements.captcha.value = '';
            showError('captcha', '');
            form.elements.captcha.focus();
        });
    }

    if (lockSeconds === 0) {
        focusFirstEmpty();
    }

    // coming back with the browser's back button: load the page fresh, so the lockout state is right
    window.addEventListener('pageshow', function (event) {
        if (event.persisted && submitting) {
            window.location.reload();
        }
    });
}());
