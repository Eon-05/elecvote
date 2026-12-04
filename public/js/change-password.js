// change password page: strength meter, live checks, show password
(function () {
    'use strict';

    var form = document.getElementById('change-form');
    if (!form) {
        return;
    }

    var password = form.elements.password;
    var again = form.elements.password2;
    var submitButton = document.getElementById('change-submit');
    var strength = document.getElementById('strength');
    var strengthLabel = document.getElementById('strength-label');
    var showPassword = document.getElementById('show-password');
    var username = (form.getAttribute('data-username') || '').toLowerCase();
    var touched = {password: false, password2: false};
    var common = ['password', 'qwerty', '12345678', '11111111', 'letmein', 'welcome', 'iloveyou', 'admin123'];
    var labels = {weak: 'Weak', medium: 'Medium', strong: 'Strong'};

    // same rule as password_strength() in php/core/validation.php
    function strengthOf(value) {
        if (value.length < 8) {
            return 'weak';
        }
        var types = 0;
        if (/[a-z]/.test(value)) { types++; }
        if (/[A-Z]/.test(value)) { types++; }
        if (/\d/.test(value)) { types++; }
        if (/[^a-zA-Z\d]/.test(value)) { types++; }
        if (types <= 2) {
            return 'weak';
        }
        return (types === 4 && value.length >= 10) ? 'strong' : 'medium';
    }

    // same wording as validate_password() on the server
    function passwordProblem(value) {
        if (value === '') {
            return 'Password is required.';
        }
        var bytes = new TextEncoder().encode(value).length;
        if (value.length < 8 || value.length > 64 || bytes > 72) {
            return 'Password must be 8 to 64 characters.';
        }
        if (strengthOf(value) === 'weak') {
            return 'Password is too weak. Use at least 3 of these: lowercase letters, uppercase letters, numbers, and symbols.';
        }
        var lower = value.toLowerCase();
        for (var i = 0; i < common.length; i++) {
            if (lower.indexOf(common[i]) !== -1) {
                return 'Password is too common. Choose something harder to guess.';
            }
        }
        if (username.length >= 3 && lower.indexOf(username) !== -1) {
            return 'Password cannot contain your username.';
        }
        return '';
    }

    function againProblem() {
        if (again.value === '') {
            return 'Re-enter your new password.';
        }
        return again.value === password.value ? '' : 'The two passwords do not match.';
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

    function anyError() {
        return document.getElementById('error-password').textContent !== ''
            || document.getElementById('error-password2').textContent !== '';
    }

    // errors show only for fields the user has touched. The button stays off while one shows
    function check() {
        showError('password', touched.password ? passwordProblem(password.value) : '');
        showError('password2', touched.password2 ? againProblem() : '');
        submitButton.disabled = anyError();
    }

    function drawStrength() {
        var level = password.value === '' ? '' : strengthOf(password.value);
        strength.setAttribute('data-level', level);
        strengthLabel.textContent = level === '' ? '' : (strengthLabel.getAttribute('data-prefix') || '') + labels[level];
    }

    password.addEventListener('input', function () {
        touched.password = true;
        // the re-entry is checked again once it has text
        touched.password2 = touched.password2 || again.value !== '';
        drawStrength();
        check();
    });

    again.addEventListener('input', function () {
        touched.password2 = true;
        check();
    });

    showPassword.checked = false;
    showPassword.addEventListener('change', function () {
        var type = showPassword.checked ? 'text' : 'password';
        password.type = type;
        again.type = type;
    });

    form.addEventListener('submit', function (event) {
        touched.password = true;
        touched.password2 = true;
        check();

        if (anyError()) {
            event.preventDefault();
            (document.getElementById('error-password').textContent !== '' ? password : again).focus();
            return;
        }

        // stops double clicks while the page loads
        submitButton.disabled = true;
        submitButton.classList.add('is-loading');
        submitButton.textContent = 'Saving...';
    });

    // the Settings pages must open at the top, so only the standalone page takes the focus
    if (!form.closest('.settings-card')) {
        password.focus({ preventScroll: true });
    }
}());
