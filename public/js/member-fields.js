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

    // the values of a slot, one per line
    function lines(slot) {
        var area = slot.querySelector('textarea');
        if (!area) {
            return [];
        }
        return area.value.split('\n').map(function (line) { return line.trim(); }).filter(function (line) { return line !== ''; });
    }

    // a saved field shows its values as chips. Edit values brings the text box back
    function collapse(slot) {
        var chips = slot.querySelector('[data-chips]');
        var edit = slot.querySelector('[data-edit-values]');
        if (!chips || !edit) {
            return;
        }
        chips.textContent = '';
        lines(slot).forEach(function (value) {
            var chip = document.createElement('span');
            chip.className = 'mf-chip';
            chip.textContent = value;
            chips.appendChild(chip);
        });
        chips.hidden = false;
        edit.hidden = false;
        slot.classList.add('is-collapsed');
    }

    function expand(slot, focus) {
        var chips = slot.querySelector('[data-chips]');
        var edit = slot.querySelector('[data-edit-values]');
        slot.classList.remove('is-collapsed');
        if (chips) {
            chips.hidden = true;
        }
        if (edit) {
            edit.hidden = true;
        }
        var area = slot.querySelector('textarea');
        if (focus && area) {
            area.focus();
        }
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

    list.addEventListener('click', function (event) {
        var editButton = event.target.closest('[data-edit-values]');
        if (editButton) {
            expand(editButton.closest('[data-slot]'), true);
            return;
        }
        // Remove empties the slot and hides it. The server removes a field whose slot comes back empty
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
        expand(slot, false);
        slot.hidden = true;
        refresh();
    });

    // saved fields without an error start as chips
    slots().forEach(function (slot) {
        if (!slot.hidden && lines(slot).length > 0 && !slot.querySelector('.is-invalid')) {
            collapse(slot);
        }
    });

    refresh();
})();
