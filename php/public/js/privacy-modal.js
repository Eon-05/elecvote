// Privacy Notice modal on the register page. The checkbox and the Accept button
// stay disabled until the notice is scrolled to the end (RA 10173)
(function () {
    'use strict';

    var modal = document.getElementById('privacy-modal');
    var openLink = document.getElementById('privacy-open');
    var consent = document.getElementById('privacy_consent');
    if (!modal || !openLink || !consent) {
        return;
    }

    var body = document.getElementById('privacy-body');
    var agree = document.getElementById('privacy-agree');
    var accept = document.getElementById('privacy-accept');
    var hint = document.getElementById('privacy-hint');
    var closeButton = document.getElementById('privacy-close');
    var opener = null;
    var accepted = consent.checked; // true when the form comes back with the box already ticked

    function atBottom() {
        return body.scrollTop + body.clientHeight >= body.scrollHeight - 4;
    }

    function updateControls() {
        var finished = accepted || atBottom();
        agree.disabled = !finished;
        accept.disabled = !(finished && agree.checked);
        hint.textContent = finished
            ? 'Tick the box, then press Accept.'
            : 'Scroll to the end of the notice to continue.';
    }

    function focusable() {
        return Array.prototype.filter.call(
            modal.querySelectorAll('button, input, [tabindex="0"]'),
            function (element) { return !element.disabled; }
        );
    }

    function openModal(trigger) {
        opener = trigger;
        modal.hidden = false;
        document.body.classList.add('modal-open');
        body.scrollTop = 0;
        agree.checked = accepted;
        updateControls();
        body.focus();
    }

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('modal-open');
        if (opener) {
            opener.focus();
        }
    }

    body.addEventListener('scroll', updateControls);
    agree.addEventListener('change', updateControls);

    // the link opens the modal on this page, not a new tab
    openLink.addEventListener('click', function (event) {
        event.preventDefault();
        openModal(openLink);
    });

    // ticking the form box opens the modal first, so the notice is read before agreeing
    consent.addEventListener('click', function (event) {
        if (consent.checked && !accepted) {
            event.preventDefault();
            openModal(consent);
        }
    });

    consent.addEventListener('change', function () {
        if (!consent.checked) {
            accepted = false;
        }
    });

    accept.addEventListener('click', function () {
        accepted = true;
        consent.checked = true;
        // lets the form validation clear its error
        consent.dispatchEvent(new Event('change', { bubbles: true }));
        closeModal();
    });

    closeButton.addEventListener('click', closeModal);
    modal.querySelector('[data-close="modal"]').addEventListener('click', closeModal);

    modal.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal();
            return;
        }
        // keep Tab inside the modal
        if (event.key === 'Tab') {
            var items = focusable();
            var first = items[0];
            var last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
}());
