(function () {
    'use strict';

    // list filters: dates and status send the form at once, the name box a moment after typing stops
    var filters = document.querySelector('form[data-filter-form]');
    if (filters) {
        var search = filters.querySelector('input[name="q"]');
        var timer = null;
        var last = search ? search.value : '';
        if (search && search.value !== '') {
            search.focus();
            search.setSelectionRange(search.value.length, search.value.length);
        }
        filters.querySelectorAll('select, input[type="date"]').forEach(function (control) {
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
})();
