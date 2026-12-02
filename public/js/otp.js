// OTP page: six digit boxes, resend countdown, and no double clicks
(function () {
    'use strict';

    var codeInput = document.getElementById('otp');
    var verifyForm = document.getElementById('otp-form');
    var verifyButton = document.getElementById('otp-submit');
    var resendButton = document.getElementById('resend-button');

    if (codeInput) {
        buildBoxes();
    }

    // six boxes that fill the real input, which stays in the form but is hidden
    function buildBoxes() {
        var boxes = [];
        var wrap = document.createElement('div');
        wrap.className = 'otp-boxes';
        wrap.setAttribute('role', 'group');
        wrap.setAttribute('aria-label', '6-digit code');

        for (var i = 0; i < 6; i++) {
            var box = document.createElement('input');
            box.type = 'text';
            box.className = 'otp-box';
            box.maxLength = 1;
            box.setAttribute('inputmode', 'numeric');
            box.setAttribute('autocomplete', i === 0 ? 'one-time-code' : 'off');
            box.setAttribute('aria-label', 'Digit ' + (i + 1));
            if (codeInput.classList.contains('is-invalid')) {
                box.classList.add('is-invalid');
            }
            boxes.push(box);
            wrap.appendChild(box);
        }

        codeInput.parentNode.insertBefore(wrap, codeInput);
        codeInput.classList.add('otp-source');
        codeInput.tabIndex = -1;
        codeInput.setAttribute('aria-hidden', 'true');
        codeInput.removeAttribute('required');

        var sync = function () {
            codeInput.value = boxes.map(function (b) { return b.value; }).join('');
        };

        var fill = function (start, digits) {
            for (var k = 0; k < digits.length && start + k < 6; k++) {
                boxes[start + k].value = digits.charAt(k);
            }
            sync();
            boxes[Math.min(start + digits.length, 5)].focus();
        };

        boxes.forEach(function (box, index) {
            box.addEventListener('input', function () {
                var digits = box.value.replace(/\D/g, '');
                box.value = digits.slice(-1);
                sync();
                if (box.value !== '' && index < 5) {
                    boxes[index + 1].focus();
                }
            });

            box.addEventListener('keydown', function (event) {
                if (event.key === 'Backspace' && box.value === '' && index > 0) {
                    boxes[index - 1].value = '';
                    boxes[index - 1].focus();
                    sync();
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    boxes[index - 1].focus();
                } else if (event.key === 'ArrowRight' && index < 5) {
                    boxes[index + 1].focus();
                }
            });

            box.addEventListener('focus', function () {
                box.select();
            });

            box.addEventListener('paste', function (event) {
                var text = (event.clipboardData || window.clipboardData).getData('text');
                var digits = text.replace(/\D/g, '').slice(0, 6 - index);
                if (digits !== '') {
                    event.preventDefault();
                    fill(index, digits);
                }
            });
        });

        // a click on the label of the hidden input goes to the first empty box
        codeInput.addEventListener('focus', function () {
            var empty = boxes.filter(function (b) { return b.value === ''; })[0];
            (empty || boxes[5]).focus();
        });

        var start = codeInput.value.replace(/\D/g, '').slice(0, 6);
        if (start !== '') {
            fill(0, start);
        } else {
            boxes[0].focus();
        }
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
