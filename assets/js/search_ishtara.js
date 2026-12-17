/*
 * assets/js/search_ishtara.js — "Ishtara" layout.
 * Diamond Search: shrinks the filter card (CSS zoom) just enough for the
 *   whole form, SUBMIT included, to fit the browser window without
 *   scrolling — and the page footer too when that still leaves the
 *   buttons a comfortable size. Re-fits when the window is resized or
 *   Advanced Filter is opened / closed. Phones keep the normal scrolling
 *   page.
 * Results / View Cart: a Select All tick box in the table's first header
 *   cell, mirroring #memoSelectAll (which memo_actions.js drives).
 *   Phones: each stone card's tick box drives the table's tick box for
 *   that stone (the table is hidden there but still does the work), and
 *   the bottom "View(Selected)" bar clicks the real View (Selected) button.
 */
(function () {
    'use strict';

    // ------------------------------------------------ Search: fit the window
    var card = document.querySelector('.ish-card');
    if (card) {
        var MIN_WITH_FOOTER = 0.72; // smallest size worth shrinking to so the footer fits too
        var MIN = 0.55;             // never smaller than this
        var fit = function () {
            card.style.zoom = '';
            if (window.innerWidth <= 720) {
                return;
            }
            var rect = card.getBoundingClientRect();
            var top = rect.top + window.scrollY;
            var height = rect.height;
            var below = document.documentElement.scrollHeight - (top + height); // page footer etc.
            var room = window.innerHeight - top - 6;
            if (height <= room - below) {
                return; // everything fits already
            }
            var z = (room - below) / height;
            if (z < MIN_WITH_FOOTER) {
                z = room / height; // keep the form itself on screen; the footer may need a scroll
            }
            if (z < 1) {
                card.style.zoom = String(Math.max(MIN, Math.floor(z * 1000) / 1000));
            }
        };
        var timer = null;
        var later = function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(fit, 60);
        };
        window.addEventListener('resize', later);
        window.addEventListener('load', fit);
        var adv = document.getElementById('dsAdvancedToggleBtn');
        if (adv) {
            adv.addEventListener('click', later);
        }
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(fit);
        }
        fit();
        return;
    }

    // ------------------------------------------------ Results: phone cards
    var table = document.querySelector('.ish-table table.results-table');
    if (!table) {
        return;
    }
    var rowBox = function (id) {
        var boxes = table.querySelectorAll('.memo-row-select');
        for (var i = 0; i < boxes.length; i++) {
            if (boxes[i].value === id) {
                return boxes[i];
            }
        }
        return null;
    };
    var cardBoxes = document.querySelectorAll('.ish-card-select');
    cardBoxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            var real = rowBox(cb.getAttribute('data-id'));
            if (real && real.checked !== cb.checked) {
                real.checked = cb.checked;
                real.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
    var syncCards = function () {
        cardBoxes.forEach(function (cb) {
            var real = rowBox(cb.getAttribute('data-id'));
            if (real) {
                cb.checked = real.checked;
                cb.closest('.ish-cardrow').classList.toggle('is-ticked', real.checked);
            }
        });
    };
    document.querySelectorAll('[data-ish-click]').forEach(function (b) {
        b.addEventListener('click', function () {
            var target = document.getElementById(b.getAttribute('data-ish-click'));
            if (target) {
                target.click();
            }
        });
    });
    window.addEventListener('pageshow', function () { window.setTimeout(syncCards, 0); });

    // ------------------------------------------------ Results: Select All in the header
    var selectAll = document.getElementById('memoSelectAll');
    var headCell = table.querySelector('thead th.results-checkbox-col');
    if (!selectAll || !headCell) {
        document.addEventListener('change', function () { window.setTimeout(syncCards, 0); });
        document.addEventListener('click', function () { window.setTimeout(syncCards, 0); });
        syncCards();
        return;
    }
    var proxy = document.createElement('input');
    proxy.type = 'checkbox';
    proxy.title = 'Select all';
    proxy.setAttribute('aria-label', 'Select all rows on this page');
    headCell.appendChild(proxy);
    proxy.addEventListener('change', function () {
        selectAll.checked = proxy.checked;
        selectAll.dispatchEvent(new Event('change', { bubbles: true }));
    });

    function refresh() {
        syncCards();
        var rows = table.querySelectorAll('.memo-row-select');
        var ticked = table.querySelectorAll('.memo-row-select:checked').length;
        proxy.checked = rows.length > 0 && ticked === rows.length;
        proxy.indeterminate = ticked > 0 && ticked < rows.length;
    }
    var again = function () { window.setTimeout(refresh, 0); };
    document.addEventListener('change', again);
    document.addEventListener('click', again);
    window.addEventListener('pageshow', again);
    again();
})();
