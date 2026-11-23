// shared form rules. They match the server rules in php/core/validation.php,
// and the server checks everything again.
(function () {
    'use strict';

    var rules = {};

    // counts characters the same way as mb_strlen on the server
    function length(value) {
        return Array.from(value).length;
    }

    function letters(value) {
        return (value.match(/\p{L}/gu) || []).length;
    }

    var repeated = / {2,}|-{2,}|'{2,}|\.{2,}/;

    rules.name = function (value, label, required, minLetters) {
        minLetters = minLetters || 2;
        if (value === '') {
            return required ? label + ' is required.' : '';
        }
        var size = length(value);
        if (size < minLetters || size > 50) {
            return label + ' must be ' + minLetters + ' to 50 characters.';
        }
        if (!/^\p{L}[\p{L} .'-]*$/u.test(value)) {
            return label + ' must start with a letter and can only have letters, spaces, hyphens, apostrophes, and periods.';
        }
        if (letters(value) < minLetters) {
            return label + ' must have at least ' + minLetters + ' letters.';
        }
        if (repeated.test(value)) {
            return label + ' cannot have repeated spaces or punctuation marks.';
        }
        return '';
    };

    rules.extension = function (value) {
        if (value !== '' && !/^[A-Za-z][A-Za-z.]{0,9}$/.test(value)) {
            return 'Name extension must start with a letter and can only have letters and periods (up to 10 characters).';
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
        if (letters(value) < 2) {
            return 'Street must include a name with letters, not only numbers or symbols.';
        }
        if (/[.,#'\/-]{3,}/.test(value)) {
            return 'Street cannot have repeated symbols.';
        }
        return '';
    };

    rules.barangay = function (value) {
        if (value === '') {
            return 'Barangay is required.';
        }
        var size = length(value);
        if (size < 2 || size > 50) {
            return 'Barangay must be 2 to 50 characters.';
        }
        if (!/^[\p{L}\p{N} .'-]+$/u.test(value)) {
            return 'Barangay can only have letters, numbers, spaces, periods, apostrophes, and hyphens.';
        }
        if (letters(value) < 2) {
            return 'Barangay must include letters, not only numbers or symbols.';
        }
        if (repeated.test(value)) {
            return 'Barangay cannot have repeated spaces or punctuation marks.';
        }
        return '';
    };

    // city or municipality, province, country: letters only
    rules.place = function (value, label) {
        if (value === '') {
            return label + ' is required.';
        }
        var size = length(value);
        if (size < 2 || size > 50) {
            return label + ' must be 2 to 50 characters.';
        }
        if (!/^\p{L}[\p{L} .'-]*$/u.test(value)) {
            return label + ' must start with a letter and can only have letters, spaces, hyphens, apostrophes, and periods.';
        }
        if (letters(value) < 2) {
            return label + ' must have at least 2 letters.';
        }
        if (repeated.test(value)) {
            return label + ' cannot have repeated spaces or punctuation marks.';
        }
        return '';
    };

    rules.zip = function (value) {
        return /^(?!0000)\d{4}$/.test(value) ? '' : 'ZIP code must be 4 digits and cannot be 0000.';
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
        if (letters(value) < 3) {
            return 'Username must have at least 3 letters.';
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

    var commonParts = ['password', 'qwerty', '12345678', '11111111', 'letmein', 'welcome', 'iloveyou', 'admin123'];

    rules.password = function (password, username) {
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
        var lower = password.toLowerCase();
        for (var i = 0; i < commonParts.length; i++) {
            if (lower.indexOf(commonParts[i]) !== -1) {
                return 'Password is too common. Choose something harder to guess.';
            }
        }
        if (username && length(username) >= 3 && lower.indexOf(username.toLowerCase()) !== -1) {
            return 'Password cannot contain your username.';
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
        if (size < 2 || size > 40) {
            return 'Occupation must be 2 to 40 characters.';
        }
        if (!/^\p{L}[\p{L} .-]*$/u.test(value)) {
            return 'Occupation must start with a letter and can only have letters, spaces, hyphens, and periods.';
        }
        if (letters(value) < 2) {
            return 'Occupation must have at least 2 letters.';
        }
        if (/ {2,}|-{2,}|\.{2,}/.test(value)) {
            return 'Occupation cannot have repeated spaces, hyphens, or periods.';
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

    var weakAnswers = ['none', 'nothing', 'answer', 'noanswer', 'secret', 'test', 'unknown', 'password', 'qwerty', 'asdf', 'abcd', 'idontknow', 'dontknow', 'notapplicable'];

    rules.answer = function (value) {
        if (value === '') {
            return 'Please answer this security question.';
        }
        if (!/^\p{L}+( \p{L}+)*$/u.test(value)) {
            return 'Answer must use letters and spaces only. Spell out any numbers.';
        }
        if (length(value) > 50) {
            return 'Answer must be 50 characters or fewer.';
        }
        if (letters(value) < 4) {
            return 'Answer must have at least 4 letters.';
        }
        var plain = value.replace(/\s/g, '').toLowerCase();
        var different = {};
        Array.from(plain).forEach(function (character) { different[character] = true; });
        if (Object.keys(different).length < 3) {
            return 'Answer is too simple. Enter a real answer.';
        }
        if (weakAnswers.indexOf(plain) !== -1) {
            return 'Answer is too common. Enter a real answer.';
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
