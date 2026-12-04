(function () {
    'use strict';

    // list filters: dates and status send the form at once, the name box a moment after typing stops
    var filters = document.querySelector('form[data-filter-form]');
    if (filters) {
        var search = filters.querySelector('input[name="q"]');
        var timer = null;
        var last = search ? search.value : '';
        if (search && search.value !== '') {
            search.focus({preventScroll: true});
            search.setSelectionRange(search.value.length, search.value.length);
        }
        filters.querySelectorAll('select, input[type="date"], input[data-picker-text]').forEach(function (control) {
            control.addEventListener('change', function () { filters.requestSubmit(); });
        });
        if (search) {
            search.addEventListener('input', function () {
                window.clearTimeout(timer);
                timer = window.setTimeout(function () {
                    if (search.value !== last) {
                        last = search.value;
                        filters.requestSubmit();
                    }
                }, 450);
            });
        }
    }

    // election form: the Value list shows only the values of the chosen Member Field
    var field = document.querySelector('select[data-limit-field]');
    var value = document.querySelector('select[data-limit-value]');
    if (field && value) {
        var sync = function (reset) {
            var chosen = field.value;
            Array.prototype.forEach.call(value.options, function (option) {
                if (option.value === '') {
                    return;
                }
                var show = option.getAttribute('data-field') === chosen;
                option.hidden = !show;
                option.disabled = !show;
            });
            value.disabled = chosen === '';
            if (reset || chosen === '' || (value.selectedOptions[0] && value.selectedOptions[0].disabled)) {
                value.value = '';
            }
        };
        field.addEventListener('change', function () { sync(true); });
        sync(false);
    }

    // date boxes: the calendar button opens the browser picker and writes the choice as text
    document.querySelectorAll('[data-picker]').forEach(function (wrap) {
        var kind = wrap.getAttribute('data-picker');
        var text = wrap.querySelector('[data-picker-text]');
        var native = wrap.querySelector('[data-picker-native]');
        var open = wrap.querySelector('[data-picker-open]');
        if (!text || !native || !open) {
            return;
        }
        var shape = kind === 'date' ? /^\d{4}-\d{2}-\d{2}$/ : /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/;
        open.addEventListener('click', function () {
            var typed = text.value.trim().replace(' ', 'T');
            if (shape.test(typed)) {
                native.value = typed;
            }
            if (typeof native.showPicker === 'function') {
                try { native.showPicker(); } catch (error) { native.focus(); }
            } else {
                native.focus();
            }
        });
        native.addEventListener('change', function () {
            if (native.value === '') {
                return;
            }
            text.value = native.value.replace('T', ' ');
            text.dispatchEvent(new Event('input', {bubbles: true}));
            text.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });

    // a submit button outside its form (Save draft in the page head) is locked on submit too
    document.querySelectorAll('button[type="submit"][form]').forEach(function (button) {
        var form = document.getElementById(button.getAttribute('form'));
        if (!form) {
            return;
        }
        form.addEventListener('submit', function () {
            window.setTimeout(function () { button.disabled = true; }, 0);
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                button.disabled = false;
            }
        });
    });
})();
