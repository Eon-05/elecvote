// shared form rules. They match the server rules in php/core/validation.php,
// and the server checks everything again.
(function () {
    'use strict';

    var rules = {};

    // counts characters the same way as mb_strlen on the server
    function length(value) {
        return Array.from(value).length;
    }

    rules.name = function (value, label, required) {
        if (value === '') {
            return required ? label + ' is required.' : '';
        }
        var size = length(value);
        if (size < 2 || size > 50) {
            return label + ' must be 2 to 50 characters.';
        }
        if (!/^\p{L}[\p{L} .'-]*$/u.test(value)) {
            return label + ' can only have letters, spaces, hyphens, apostrophes, and periods.';
        }
        return '';
    };

    rules.extension = function (value) {
        if (value !== '' && !/^[A-Za-z.]{1,10}$/.test(value)) {
            return 'Name extension can only have letters and periods (up to 10 characters).';
        }
        return '';
    };

    // YYYY-MM-DD to a Date, or null when it is not a real date
    function parseDate(value) {
        var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
        if (!match) {
            return null;
        }
        var year = Number(match[1]);
        var month = Number(match[2]);
        var day = Number(match[3]);
        var date = new Date(year, month - 1, day);
        if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
            return null;
        }
        return date;
    }

    function calculateAge(date) {
        var today = new Date();
        var age = today.getFullYear() - date.getFullYear();
        var months = today.getMonth() - date.getMonth();
        if (months < 0 || (months === 0 && today.getDate() < date.getDate())) {
            age--;
        }
        return age;
    }

    rules.birthdate = function (value) {
        if (value === '') {
            return 'Birthdate is required.';
        }
        var date = parseDate(value);
        if (date === null) {
            return 'Enter a valid birthdate.';
        }
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        if (date > today) {
            return 'Birthdate cannot be in the future.';
        }
        var age = calculateAge(date);
        if (age < 18) {
            return 'You must be at least 18 years old to register.';
        }
        if (age > 120) {
            return 'Enter a valid birthdate.';
        }
        return '';
    };

    rules.street = function (value) {
        if (value === '') {
            return 'Street is required.';
        }
        var size = length(value);
        if (size < 2 || size > 100) {
            return 'Street must be 2 to 100 characters.';
        }
        if (!/^[\p{L}\p{N} .,#'\/-]+$/u.test(value)) {
            return "Street can only have letters, numbers, spaces, and these marks: . , # ' / -";
        }
        return '';
    };

    rules.place = function (value, label) {
        if (value === '') {
            return label + ' is required.';
        }
        var size = length(value);
        if (size < 2 || size > 50) {
            return label + ' must be 2 to 50 characters.';
        }
        if (!/^[\p{L}\p{N} .'-]+$/u.test(value)) {
            return label + ' can only have letters, numbers, spaces, periods, apostrophes, and hyphens.';
        }
        return '';
    };

    rules.zip = function (value) {
        return /^\d{4}$/.test(value) ? '' : 'ZIP code must be 4 digits.';
    };

    rules.email = function (value) {
        if (value === '') {
            return 'Email is required.';
        }
        if (length(value) > 100) {
            return 'Email must be 100 characters or fewer.';
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Enter a valid email address, for example name@example.com.';
        }
        return '';
    };

    rules.username = function (value) {
        if (value === '') {
            return 'Username is required.';
        }
        var size = length(value);
        if (size < 6 || size > 20) {
            return 'Username must be 6 to 20 characters.';
        }
        if (!/^[A-Za-z0-9_]+$/.test(value)) {
            return 'Username can only have letters, numbers, and underscores.';
        }
        return '';
    };

    // weak, medium, or strong
    rules.passwordStrength = function (password) {
        if (length(password) < 8) {
            return 'weak';
        }
        var types = 0;
        if (/[a-z]/.test(password)) { types++; }
        if (/[A-Z]/.test(password)) { types++; }
        if (/\d/.test(password)) { types++; }
        if (/[^a-zA-Z\d]/.test(password)) { types++; }
        if (types <= 2) {
            return 'weak';
        }
        if (types === 4 && length(password) >= 10) {
            return 'strong';
        }
        return 'medium';
    };

    rules.password = function (password) {
        if (password === '') {
            return 'Password is required.';
        }
        var size = length(password);
        var bytes = new TextEncoder().encode(password).length;
        if (size < 8 || size > 64 || bytes > 72) {
            return 'Password must be 8 to 64 characters.';
        }
        if (rules.passwordStrength(password) === 'weak') {
            return 'Password is too weak. Use at least 3 of these: lowercase letters, uppercase letters, numbers, and symbols.';
        }
        return '';
    };

    rules.passwordConfirm = function (confirm, password) {
        if (confirm === '') {
            return 'Please re-enter your password.';
        }
        return confirm === password ? '' : 'Passwords do not match.';
    };

    rules.sex = function (value) {
        return (value === 'Male' || value === 'Female') ? '' : 'Please select a valid option for Sex.';
    };

    rules.civilStatus = function (value) {
        var allowed = ['Single', 'Married', 'Widowed', 'Separated'];
        return allowed.indexOf(value) !== -1 ? '' : 'Please select a valid civil status.';
    };

    rules.occupation = function (value) {
        if (value === '') {
            return 'Occupation is required.';
        }
        var size = length(value);
        if (size < 2 || size > 40 || !/^[\p{L} .-]+$/u.test(value)) {
            return 'Occupation must be 2 to 40 letters (spaces, hyphens, and periods allowed).';
        }
        return '';
    };

    rules.contact = function (value) {
        var digits = value.replace(/[\s-]/g, '');
        return /^09\d{9}$/.test(digits) ? '' : 'Contact number must be 11 digits and start with 09.';
    };

    rules.question = function (value) {
        return value === '' ? 'Please choose a security question.' : '';
    };

    rules.answer = function (value) {
        if (value === '') {
            return 'Please answer this security question.';
        }
        var size = length(value);
        if (size < 2 || size > 50) {
            return 'Answer must be 2 to 50 characters.';
        }
        if (!/^\p{L}+( \p{L}+)*$/u.test(value)) {
            return 'Answer must use letters and spaces only. Spell out any numbers.';
        }
        return '';
    };

    rules.captcha = function (value) {
        return value === '' ? 'Enter the CAPTCHA text.' : '';
    };

    rules.consent = function (checked) {
        return checked ? '' : 'You must accept the Privacy Notice to register.';
    };

    window.ElecVote = {
        rules: rules,
        parseDate: parseDate,
        calculateAge: calculateAge
    };
}());
