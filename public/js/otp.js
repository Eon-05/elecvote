// OTP page: digits only in the code box, resend countdown, and no double clicks
(function () {
    'use strict';

    var codeInput = document.getElementById('otp');
    var verifyForm = document.getElementById('otp-form');
    var verifyButton = document.getElementById('otp-submit');
    var resendButton = document.getElementById('resend-button');

    if (codeInput) {
        codeInput.focus();
        codeInput.addEventListener('input', function () {
            codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 6);
        });
    }

    if (verifyForm && verifyButton) {
        verifyForm.addEventListener('submit', function () {
            verifyButton.disabled = true;
            verifyButton.textContent = 'Checking...';
        });
    }

    // 60-second cooldown before another code can be asked for (SR-29)
    if (resendButton && resendButton.getAttribute('data-locked') !== 'yes') {
        var wait = parseInt(resendButton.getAttribute('data-wait'), 10) || 0;

        var tick = function () {
            if (wait > 0) {
                resendButton.disabled = true;
                resendButton.textContent = 'Resend code in ' + wait + 's';
                wait--;
                window.setTimeout(tick, 1000);
            } else {
                resendButton.disabled = false;
                resendButton.textContent = 'Resend code';
            }
        };
        tick();

        resendButton.form.addEventListener('submit', function () {
            resendButton.disabled = true;
            resendButton.textContent = 'Sending...';
        });
    }
}());
