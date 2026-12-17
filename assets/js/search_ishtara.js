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

    // ------------------------------------------------ Results: Select All in the header
    var table = document.querySelector('.ish-table table.results-table');
    var selectAll = document.getElementById('memoSelectAll');
    var headCell = table && table.querySelector('thead th.results-checkbox-col');
    if (!table || !selectAll || !headCell) {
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
