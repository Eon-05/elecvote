// toast messages on public pages: close button, and they fade out by themselves
(function () {
    'use strict';

    var toasts = document.querySelectorAll('#toast-region .toast');

    function hide(toast) {
        toast.classList.add('is-leaving');
        window.setTimeout(function () {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }

    Array.prototype.forEach.call(toasts, function (toast) {
        var close = toast.querySelector('.toast-close');
        if (close) {
            close.addEventListener('click', function () {
                hide(toast);
            });
        }
        // errors stay a little longer
        var wait = toast.classList.contains('toast-error') ? 8000 : 5000;
        window.setTimeout(function () {
            hide(toast);
        }, wait);
    });
}());
