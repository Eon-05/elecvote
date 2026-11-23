// registration page: inline checks, live username check, strength meter, age, and small helpers
(function () {
    'use strict';

    var form = document.getElementById('register-form');
    if (!form || !window.ElecVote) {
        return;
    }

    var R = window.ElecVote.rules;
    var touched = {};
    var usernameState = 'unknown'; // unknown, checking, available, taken
    var usernameTimer = null;

    // field name -> a function that returns an error message, or '' when the value is fine
    var checks = {
        first_name: function (v) { return R.name(v, 'First name', true); },
        middle_name: function (v) { return R.name(v, 'Middle name', false); },
        family_name: function (v) { return R.name(v, 'Family name', true); },
        name_extension: function (v) { return R.extension(v); },
        birthdate: function (v) { return R.birthdate(v); },
        address_street: function (v) { return R.street(v); },
        address_barangay: function (v) { return R.place(v, 'Barangay'); },
        address_municipality: function (v) { return R.place(v, 'City or municipality'); },
        address_province: function (v) { return R.place(v, 'Province'); },
        address_country: function (v) { return R.place(v, 'Country'); },
        address_zip: function (v) { return R.zip(v); },
        email: function (v) { return R.email(v); },
        username: function (v) {
            var message = R.username(v);
            if (message === '' && usernameState === 'taken') {
                return 'This username is already taken.';
            }
            return message;
        },
        password: function (v) { return R.password(v); },
        password_confirm: function (v) { return R.passwordConfirm(v, value('password')); },
        sex: function (v) { return R.sex(v); },
        civil_status: function (v) { return R.civilStatus(v); },
        occupation: function (v) { return R.occupation(v); },
        contact_number: function (v) { return R.contact(v); },
        question_1: function (v) { return R.question(v); },
        question_2: function (v) { return R.question(v); },
        question_3: function (v) { return R.question(v); },
        answer_1: function (v) { return R.answer(v); },
        answer_2: function (v) { return R.answer(v); },
        answer_3: function (v) { return R.answer(v); },
        captcha: function (v) { return R.captcha(v); },
        privacy_consent: function () { return R.consent(form.elements.privacy_consent.checked); }
    };

    var order = Object.keys(checks);

    // passwords are not trimmed, other fields are
    function value(name) {
        var element = form.elements[name];
        if (!element) {
            return '';
        }
        return (name === 'password' || name === 'password_confirm') ? element.value : element.value.trim();
    }

    function showError(name, message) {
        var box = document.getElementById('error-' + name);
        var input = form.elements[name];
        if (box) {
            box.textContent = message;
        }
        if (input) {
            input.classList.toggle('is-invalid', message !== '');
            if (message !== '') {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        }
    }

    function validateField(name) {
        var message = checks[name](value(name));
        showError(name, message);
        return message;
    }

    // check a field once the user has left it, and again on every change after that
    function watch(name) {
        var input = form.elements[name];
        if (!input) {
            return;
        }
        var eventName = (input.tagName === 'SELECT' || input.type === 'checkbox') ? 'change' : 'input';

        input.addEventListener('blur', function () {
            touched[name] = true;
            validateField(name);
        });
        input.addEventListener(eventName, function () {
            if (touched[name]) {
                validateField(name);
            }
        });
    }

    order.forEach(watch);

    // age is worked out from the birthdate (the server works it out again)
    var birthdate = form.elements.birthdate;
    var age = form.elements.age;

    function updateAge() {
        var date = window.ElecVote.parseDate(birthdate.value);
        if (date === null) {
            age.value = '';
            return;
        }
        var years = window.ElecVote.calculateAge(date);
        age.value = years >= 0 ? String(years) : '';
    }

    birthdate.addEventListener('input', updateAge);
    birthdate.addEventListener('change', updateAge);
    updateAge();

    // contact number shows as 0917 123 4567
    var contact = form.elements.contact_number;

    function formatContact() {
        var digits = contact.value.replace(/\D/g, '').slice(0, 11);
        var parts = [digits.slice(0, 4), digits.slice(4, 7), digits.slice(7, 11)];
        contact.value = parts.filter(function (part) { return part !== ''; }).join(' ');
    }

    contact.addEventListener('input', formatContact);
    formatContact();

    // strength meter
    var passwordInput = form.elements.password;
    var meter = document.getElementById('strength');
    var meterLabel = document.getElementById('strength-label');
    var labels = { weak: 'Weak', medium: 'Medium', strong: 'Strong' };

    function updateStrength() {
        var password = passwordInput.value;
        if (password === '') {
            meter.setAttribute('data-level', 'none');
            meterLabel.textContent = 'Enter a password';
            return;
        }
        var level = R.passwordStrength(password);
        meter.setAttribute('data-level', level);
        meterLabel.textContent = labels[level];
    }

    passwordInput.addEventListener('input', function () {
        updateStrength();
        if (touched.password_confirm) {
            validateField('password_confirm');
        }
    });
    updateStrength();

    // live username check (FR-4)
    var usernameInput = form.elements.username;
    var usernameStatus = document.getElementById('username-status');

    function setStatus(text, good) {
        usernameStatus.textContent = text;
        usernameStatus.classList.toggle('status-good', good);
    }

    function checkUsername() {
        var typed = usernameInput.value.trim();
        usernameState = 'unknown';
        setStatus('', false);
        window.clearTimeout(usernameTimer);

        if (R.username(typed) !== '') {
            return;
        }

        usernameState = 'checking';
        setStatus('Checking...', false);
        usernameTimer = window.setTimeout(function () {
            fetch('/api/username-check?username=' + encodeURIComponent(typed), { credentials: 'same-origin' })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    // ignore an answer for a name that is no longer in the box
                    if (usernameInput.value.trim() !== typed) {
                        return;
                    }
                    if (data.valid && data.available) {
                        usernameState = 'available';
                        setStatus('Username is available.', true);
                        showError('username', '');
                    } else if (data.valid) {
                        usernameState = 'taken';
                        setStatus('', false);
                        showError('username', 'This username is already taken.');
                    }
                })
                .catch(function () {
                    // the server checks again on submit
                    usernameState = 'unknown';
                    setStatus('', false);
                });
        }, 400);
    }

    usernameInput.addEventListener('input', checkUsername);

    // a question picked in one list is disabled in the other two (SR-24)
    var selects = [form.elements.question_1, form.elements.question_2, form.elements.question_3];

    function syncQuestions() {
        selects.forEach(function (select) {
            Array.prototype.forEach.call(select.options, function (option) {
                var usedElsewhere = option.value !== '' && selects.some(function (other) {
                    return other !== select && other.value === option.value;
                });
                option.disabled = usedElsewhere;
            });
        });
        document.getElementById('error-questions').textContent = '';
    }

    selects.forEach(function (select) {
        select.addEventListener('change', syncQuestions);
    });
    syncQuestions();

    // new CAPTCHA image
    var captchaImage = document.getElementById('captcha-image');
    document.getElementById('captcha-refresh').addEventListener('click', function () {
        captchaImage.src = '/captcha?t=' + Date.now();
        form.elements.captcha.value = '';
        form.elements.captcha.focus();
    });

    var submitButton = document.getElementById('register-submit');
    var formAlert = document.getElementById('form-alert');

    // wizard: four steps, one shown at a time
    var steps = Array.prototype.slice.call(form.querySelectorAll('.wizard-step'));
    var stepperItems = Array.prototype.slice.call(document.querySelectorAll('#stepper .step'));
    var stepStatus = document.getElementById('step-status');
    var backButton = document.getElementById('wizard-back');
    var nextButton = document.getElementById('wizard-next');
    var stepNames = ['Personal Info', 'Address', 'Account & Security', 'Verification'];
    var total = steps.length;
    var current = 1;

    // the fields of one step that have a rule in "checks"
    function fieldsOfStep(number) {
        var names = [];
        Array.prototype.forEach.call(steps[number - 1].querySelectorAll('input[name], select[name]'), function (element) {
            if (checks[element.name]) {
                names.push(element.name);
            }
        });
        return names;
    }

    function stepOfField(name) {
        var box = form.elements[name].closest('.wizard-step');
        return box ? Number(box.getAttribute('data-step')) : 1;
    }

    function showStep(number, moveFocus) {
        current = number;

        steps.forEach(function (fieldset, index) {
            fieldset.classList.toggle('is-current', index + 1 === number);
        });
        stepperItems.forEach(function (item, index) {
            var position = index + 1;
            item.classList.toggle('is-active', position === number);
            item.classList.toggle('is-done', position < number);
            if (position === number) {
                item.setAttribute('aria-current', 'step');
            } else {
                item.removeAttribute('aria-current');
            }
        });

        backButton.hidden = number === 1;
        nextButton.hidden = number === total;
        submitButton.hidden = number !== total;
        stepStatus.textContent = 'Step ' + number + ' of ' + total + ': ' + stepNames[number - 1];

        if (moveFocus) {
            var first = steps[number - 1].querySelector('input:not([readonly]), select');
            if (first) {
                first.focus();
            }
        }
    }

    // checks every field of a step. Returns the first bad field name, or null
    function validateStep(number) {
        var firstBad = null;
        fieldsOfStep(number).forEach(function (name) {
            touched[name] = true;
            if (validateField(name) !== '' && firstBad === null) {
                firstBad = name;
            }
        });
        return firstBad;
    }

    function goNext() {
        var bad = validateStep(current);
        if (bad !== null) {
            formAlert.textContent = 'Please fix the highlighted fields.';
            form.elements[bad].focus();
            return;
        }
        formAlert.textContent = '';
        showStep(current + 1, true);
    }

    nextButton.addEventListener('click', goNext);
    backButton.addEventListener('click', function () {
        formAlert.textContent = '';
        showStep(current - 1, true);
    });

    // without this script every step stays visible, so the form still works
    form.classList.add('wizard-ready');
    showStep(parseInt(form.getAttribute('data-start-step'), 10) || 1, false);

    // submit: steps 1 to 3 go forward (also when Enter is pressed), step 4 checks everything
    form.addEventListener('submit', function (event) {
        if (current < total) {
            event.preventDefault();
            goNext();
            return;
        }

        var firstBad = null;
        order.forEach(function (name) {
            touched[name] = true;
            if (validateField(name) !== '' && firstBad === null) {
                firstBad = name;
            }
        });

        if (firstBad !== null) {
            event.preventDefault();
            formAlert.textContent = 'Please fix the highlighted fields.';
            // go to the step that holds the first problem
            showStep(stepOfField(firstBad), false);
            form.elements[firstBad].focus();
            return;
        }

        formAlert.textContent = '';
        // stops double clicks while the page loads
        submitButton.disabled = true;
        submitButton.classList.add('is-loading');
        submitButton.textContent = 'Creating account...';
    });

    // coming back with the browser's back button: let the button work again
    window.addEventListener('pageshow', function () {
        submitButton.disabled = false;
        submitButton.classList.remove('is-loading');
        submitButton.textContent = 'Create account';
    });
}());
