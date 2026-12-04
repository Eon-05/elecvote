// shared behavior for role pages: toasts, confirm modal, list search and the upload field (X.3)
// every text is written with textContent, so nothing a user typed can run as HTML
(function () {
    'use strict';

    // ---------- toasts ----------
    var region = document.getElementById('toast-region');

    function dismiss(toast) {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }

    function watchToast(toast) {
        var wait = toast.classList.contains('toast-error') ? 8000 : 5000;
        var timer = window.setTimeout(function () { dismiss(toast); }, wait);
        toast.addEventListener('click', function () {
            window.clearTimeout(timer);
            dismiss(toast);
        });
    }

    function showToast(type, text) {
        if (!region) {
            return;
        }
        var toast = document.createElement('div');
        toast.className = 'toast toast-' + (type === 'success' ? 'success' : 'error');
        toast.setAttribute('role', 'status');
        toast.textContent = text;
        region.appendChild(toast);
        watchToast(toast);
    }

    if (region) {
        Array.prototype.forEach.call(region.querySelectorAll('.toast'), watchToast);
    }
    window.ElecVoteUI = { toast: showToast };

    // ---------- confirm modal ----------
    // a button with data-confirm-title asks first. Optional: data-confirm-text, data-confirm-button, data-confirm-danger
    var modal = document.getElementById('confirm-modal');
    var okButton = document.getElementById('confirm-ok');
    var cancelButton = document.getElementById('confirm-cancel');
    var pending = null;
    var opener = null;

    function closeModal() {
        if (!modal) {
            return;
        }
        modal.hidden = true;
        document.body.classList.remove('modal-open');
        pending = null;
        if (opener && document.body.contains(opener)) {
            opener.focus({ preventScroll: true });
        }
        opener = null;
    }

    function openModal(button) {
        document.getElementById('confirm-title').textContent = button.getAttribute('data-confirm-title') || 'Are you sure?';
        document.getElementById('confirm-text').textContent = button.getAttribute('data-confirm-text') || '';
        okButton.textContent = button.getAttribute('data-confirm-button') || 'Confirm';
        okButton.className = 'btn btn-sm ' + (button.hasAttribute('data-confirm-danger') ? 'btn-danger' : 'btn-primary');
        pending = button;
        opener = button;
        modal.hidden = false;
        document.body.classList.add('modal-open');
        cancelButton.focus({ preventScroll: true });
    }

    if (modal && okButton && cancelButton) {
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-confirm-title]');
            if (!button || button.getAttribute('data-confirmed') === 'yes') {
                return;
            }
            event.preventDefault();
            openModal(button);
        });

        okButton.addEventListener('click', function () {
            var button = pending;
            if (!button) {
                return;
            }
            modal.hidden = true;
            document.body.classList.remove('modal-open');
            pending = null;
            button.setAttribute('data-confirmed', 'yes');
            if (button.form) {
                button.form.requestSubmit(button);
            } else {
                button.click();
            }
        });

        cancelButton.addEventListener('click', closeModal);
        modal.querySelector('[data-confirm-close]').addEventListener('click', closeModal);

        document.addEventListener('keydown', function (event) {
            if (modal.hidden) {
                return;
            }
            if (event.key === 'Escape') {
                closeModal();
            } else if (event.key === 'Tab') {
                // keep the focus on the two buttons
                var first = cancelButton;
                var last = okButton;
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });
    }

    // ---------- keep the scroll position after an action ----------
    // a button on a list posts the form and the page reloads at the top. The position is saved before
    // the post and put back when the same page opens again, so the page does not jump
    var SCROLL_KEY = 'elecvote-scroll';
    try {
        var saved = JSON.parse(window.sessionStorage.getItem(SCROLL_KEY) || 'null');
        window.sessionStorage.removeItem(SCROLL_KEY);
        if (saved && saved.path === window.location.pathname && typeof saved.y === 'number') {
            window.scrollTo(0, saved.y);
        }
    } catch (e) {
        // storage can be blocked, the page then opens at the top as before
    }
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || (form.method || '').toLowerCase() !== 'post') {
            return;
        }
        try {
            window.sessionStorage.setItem(SCROLL_KEY, JSON.stringify({ path: window.location.pathname, y: window.scrollY }));
        } catch (e) {
            // ignore
        }
    }, true);

    // ---------- list search: send the form a moment after typing stops ----------
    Array.prototype.forEach.call(document.querySelectorAll('input[data-autosubmit]'), function (input) {
        var timer = null;
        var last = input.value;

        // after the page reloads with a search, put the cursor back at the end of the box
        if (input.value !== '') {
            input.focus({ preventScroll: true });
            input.setSelectionRange(input.value.length, input.value.length);
        }

        input.addEventListener('input', function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                if (input.value !== last) {
                    last = input.value;
                    input.form.submit();
                }
            }, 450);
        });
    });

    // ---------- upload field ----------
    function formatSize(bytes) {
        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(1) + ' MB';
        }
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    Array.prototype.forEach.call(document.querySelectorAll('[data-upload]'), function (box) {
        var input = box.querySelector('input[type="file"]');
        var drop = box.querySelector('.upload-drop');
        var row = box.querySelector('.upload-file');
        var error = box.querySelector('.field-error');
        var types = (box.getAttribute('data-types') || '').split(',');
        var max = parseInt(box.getAttribute('data-max'), 10) || 2097152;

        function showError(text) {
            error.textContent = text;
            if (text) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        }

        function clear() {
            input.value = '';
            row.hidden = true;
            drop.hidden = false;
        }

        function check() {
            var file = input.files && input.files[0];
            if (!file) {
                clear();
                return;
            }
            if (types.indexOf(file.type) === -1 || file.size > max) {
                clear();
                showError(box.getAttribute('data-message'));
                return;
            }
            showError('');
            var dot = file.name.lastIndexOf('.');
            box.querySelector('.upload-badge').textContent = dot > -1 ? file.name.slice(dot + 1, dot + 5).toUpperCase() : 'FILE';
            box.querySelector('.upload-name').textContent = file.name;
            box.querySelector('.upload-size').textContent = formatSize(file.size);
            drop.hidden = true;
            row.hidden = false;
        }

        input.addEventListener('change', check);
        box.querySelector('.upload-remove').addEventListener('click', function () {
            clear();
            showError('');
            input.focus();
        });

        drop.addEventListener('dragover', function (event) {
            event.preventDefault();
            drop.classList.add('is-over');
        });
        drop.addEventListener('dragleave', function () {
            drop.classList.remove('is-over');
        });
        drop.addEventListener('drop', function (event) {
            event.preventDefault();
            drop.classList.remove('is-over');
            if (event.dataTransfer && event.dataTransfer.files.length > 0) {
                input.files = event.dataTransfer.files;
                check();
            }
        });
    });
}());
