// log-in page: lockout countdown, show password, CAPTCHA refresh, and small checks
(function () {
    'use strict';

    var form = document.getElementById('login-form');
    if (!form) {
        return;
    }

    var submitButton = document.getElementById('login-submit');
    var lockAlert = document.getElementById('lock-alert');
    var lockTime = document.getElementById('lock-time');
    var submitting = false;
    var lockSeconds = parseInt(form.getAttribute('data-lock-seconds'), 10) || 0;

    // 45s or 2m 05s, same as format_wait() in php/core/lockout.php
    function formatWait(seconds) {
        if (seconds < 60) {
            return seconds + 's';
        }
        var rest = seconds % 60;
        return Math.floor(seconds / 60) + 'm ' + (rest < 10 ? '0' : '') + rest + 's';
    }

    // the server already refuses the log-in while locked. This only shows the time and keeps the button off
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
            form.elements.username.focus();
        }, 500);
    }

    // show password
    var showPassword = document.getElementById('show-password');
    showPassword.checked = false;
    showPassword.addEventListener('change', function () {
        form.elements.password.type = showPassword.checked ? 'text' : 'password';
    });

    // the same wording as the server. Nothing here says what a good username or password looks like
    var required = {
        username: 'Enter your username.',
        password: 'Enter your password.',
        captcha: 'Enter the CAPTCHA text.'
    };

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

    Object.keys(required).forEach(function (name) {
        form.elements[name].addEventListener('input', function () {
            showError(name, '');
        });
    });

    form.addEventListener('submit', function (event) {
        var firstBad = null;
        Object.keys(required).forEach(function (name) {
            var value = form.elements[name].value;
            var empty = (name === 'password' ? value : value.trim()) === '';
            showError(name, empty ? required[name] : '');
            if (empty && firstBad === null) {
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

    // new CAPTCHA image
    var captchaImage = document.getElementById('captcha-image');
    document.getElementById('captcha-refresh').addEventListener('click', function () {
        captchaImage.src = '/captcha?t=' + Date.now();
        form.elements.captcha.value = '';
        showError('captcha', '');
        form.elements.captcha.focus();
    });

    // start on the first empty field
    if (lockSeconds === 0) {
        (form.elements.username.value === '' ? form.elements.username : form.elements.password).focus();
    }

    // coming back with the browser's back button: load the page fresh, so the lockout state is right
    window.addEventListener('pageshow', function (event) {
        if (event.persisted && submitting) {
            window.location.reload();
        }
    });
}());
