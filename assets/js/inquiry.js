/*
 * Inquiry form (templates/search/_parts/inquiry_modal.php).
 *  - #inquiryBtn (Results): the ticked rows (.memo-row-select:checked).
 *  - [data-inquiry-ids] (Diamond Details): the stone id(s) in the attribute.
 * Sends to modules/user/inquiry_submit.php and shows the order number.
 */
(function () {
    'use strict';
    var modal = document.getElementById('inquiryModal');
    var form = document.getElementById('inquiryForm');
    if (!modal || !form) { return; }
    var idsInput = document.getElementById('inqIds');
    var stonesEl = document.getElementById('inqStones');
    var msg = document.getElementById('inqMsg');
    var submit = document.getElementById('inqSubmit');

    function say(text, kind) {
        msg.textContent = text;
        msg.className = 'inq-msg' + (kind ? ' inq-msg--' + kind : '');
        msg.hidden = !text;
    }
    function open(ids) {
        if (!ids.length) {
            alert('Please tick at least one stone first.');
            return;
        }
        idsInput.value = ids.join(',');
        stonesEl.textContent = ids.length === 1 ? '1 stone selected' : ids.length + ' stones selected';
        say('');
        form.hidden = false;
        submit.disabled = false;
        submit.textContent = 'Send inquiry';
        form.querySelectorAll('input, textarea').forEach(function (el) { el.disabled = false; });
        modal.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        var first = form.querySelector('input[name=name]');
        if (first) { first.focus(); }
    }
    function close() {
        modal.hidden = true;
        document.documentElement.style.overflow = '';
    }

    var resultsBtn = document.getElementById('inquiryBtn');
    if (resultsBtn) {
        resultsBtn.addEventListener('click', function () {
            open(Array.from(document.querySelectorAll('.memo-row-select:checked')).map(function (cb) { return cb.value; }));
        });
    }
    document.querySelectorAll('[data-inquiry-ids]').forEach(function (b) {
        b.addEventListener('click', function () {
            open(b.getAttribute('data-inquiry-ids').split(',').filter(Boolean));
        });
    });
    modal.querySelectorAll('[data-inq-close]').forEach(function (b) { b.addEventListener('click', close); });
    modal.addEventListener('click', function (e) { if (e.target === modal) { close(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { close(); } });

    var same = document.getElementById('inqSameAddr');
    if (same) {
        same.addEventListener('click', function () {
            for (var i = 1; i <= 4; i++) {
                form.elements['ship_to_' + i].value = form.elements['invoice_to_' + i].value;
            }
        });
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var name = form.elements.name.value.trim();
        var email = form.elements.email.value.trim();
        var inv = [1, 2, 3, 4].map(function (i) { return form.elements['invoice_to_' + i].value.trim(); }).join('');
        if (!name) { say('Please enter your name.', 'error'); form.elements.name.focus(); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { say('Please enter a valid e-mail address.', 'error'); form.elements.email.focus(); return; }
        if (!inv) { say('Please fill in the Invoice to address.', 'error'); form.elements.invoice_to_1.focus(); return; }

        submit.disabled = true;
        submit.textContent = 'Sending…';
        say('');
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Unexpected reply from the server (' + r.status + ').' }; }); })
            .then(function (d) {
                if (d.ok) {
                    say(d.message, 'ok');
                    submit.textContent = 'Sent — ' + d.order_no;
                    form.querySelectorAll('input:not([type=hidden]), textarea').forEach(function (el) { el.disabled = true; });
                } else {
                    say(d.message || 'The inquiry could not be sent.', 'error');
                    submit.disabled = false;
                    submit.textContent = 'Send inquiry';
                }
            })
            .catch(function () {
                say('The inquiry could not be sent — please check your connection and try again.', 'error');
                submit.disabled = false;
                submit.textContent = 'Send inquiry';
            });
    });
})();
