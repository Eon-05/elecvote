(function () {
    'use strict';

    var list = document.getElementById('mf-list');
    var addButton = document.getElementById('add-field');
    var leftLabel = document.getElementById('fields-left');
    if (!list || !addButton) {
        return;
    }

    function slots() {
        return Array.prototype.slice.call(list.querySelectorAll('[data-slot]'));
    }

    // the Add button shows how many slots are still free
    function refresh() {
        var left = slots().filter(function (slot) { return slot.hidden; }).length;
        if (leftLabel) {
            leftLabel.textContent = String(left);
        }
        addButton.hidden = left === 0;
    }

    addButton.addEventListener('click', function () {
        var next = slots().filter(function (slot) { return slot.hidden; })[0];
        if (!next) {
            return;
        }
        next.hidden = false;
        var name = next.querySelector('input[type="text"]');
        if (name) {
            name.focus();
        }
        refresh();
    });

    // Remove empties the slot and hides it. The server removes a field whose slot comes back empty
    list.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-field]');
        if (!button) {
            return;
        }
        var slot = button.closest('[data-slot]');
        slot.querySelectorAll('input[type="text"], textarea').forEach(function (input) {
            input.value = '';
            input.classList.remove('is-invalid');
        });
        slot.querySelectorAll('.field-error').forEach(function (box) {
            box.textContent = '';
        });
        slot.hidden = true;
        refresh();
    });

    refresh();
})();
