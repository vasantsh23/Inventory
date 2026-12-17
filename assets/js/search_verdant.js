/*
 * assets/js/search_verdant.js — extras for the "Verdant" layout.
 * Diamond Search:
 *   - Colorless / Fancy switch: shows the Color pills or the fancy-colour
 *     filters (the Color heading with the switch always stays); the
 *     hidden group's choices are reset so they don't filter.
 *   - − / + buttons beside the From / To boxes.
 * Results and View Cart:
 *   - a Select All tick box in the table header (mirrors #memoSelectAll,
 *     which memo_actions.js drives);
 *   - "Your Selection" boxes: pieces, carats, average discount
 *     (from each row's data-rap), average price per carat, total price —
 *     for the ticked rows, like the totals line they replace.
 */
(function () {
    'use strict';

    function fire(el, type) {
        el.dispatchEvent(new Event(type, { bubbles: true }));
    }

    // ---------------------------------------------------- Colorless / Fancy
    var toggle = document.querySelector('.vd-toggle');
    if (toggle) {
        var buttons = toggle.querySelectorAll('[data-vd-colour]');
        var resetGroup = function (selector) {
            document.querySelectorAll(selector).forEach(function (sec) {
                var btn = sec.querySelector('.ds-section-reset-btn');
                if (btn) {
                    btn.click();
                    return;
                }
                sec.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                    if (cb.checked && !cb.hasAttribute('data-flag')) {
                        cb.checked = false;
                        fire(cb, 'change');
                    }
                });
            });
        };
        buttons.forEach(function (b) {
            b.addEventListener('click', function () {
                var fancy = b.getAttribute('data-vd-colour') === 'fancy';
                if ((b.getAttribute('aria-pressed') === 'true')) {
                    return;
                }
                buttons.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
                // clear the group being hidden first, then swap
                resetGroup(fancy ? '.vd-white-only' : '.vd-fancy-only');
                document.querySelectorAll('.vd-white-only').forEach(function (s) { s.classList.toggle('vd-collapsed', fancy); });
                document.querySelectorAll('.vd-fancy-only').forEach(function (s) { s.classList.toggle('vd-off', !fancy); });
            });
        });
        // the main Reset goes back to Colorless
        var mainReset = document.getElementById('dsResetBtn');
        if (mainReset) {
            mainReset.addEventListener('click', function () {
                buttons.forEach(function (x) { x.setAttribute('aria-pressed', x.getAttribute('data-vd-colour') === 'white' ? 'true' : 'false'); });
                document.querySelectorAll('.vd-white-only').forEach(function (s) { s.classList.remove('vd-collapsed'); });
                document.querySelectorAll('.vd-fancy-only').forEach(function (s) { s.classList.add('vd-off'); });
            });
        }
    }

    // ---------------------------------------------------- − / + steppers
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest && ev.target.closest('[data-vd-step]');
        if (!btn) {
            return;
        }
        var input = btn.parentNode.querySelector('input');
        if (!input) {
            return;
        }
        var step = parseFloat(input.getAttribute('step')) || 1;
        var dir = parseInt(btn.getAttribute('data-vd-step'), 10) || 0;
        var now = parseFloat(input.value);
        var next = Math.max(0, (isNaN(now) ? 0 : now) + dir * step);
        var decimals = (String(step).split('.')[1] || '').length;
        input.value = next.toFixed(decimals);
        fire(input, 'input');
        fire(input, 'change');
    });

    // ---------------------------------------------------- Results
    var table = document.querySelector('.vd-table table.results-table');
    if (!table) {
        return;
    }

    // Select All in the header
    var selectAll = document.getElementById('memoSelectAll');
    var headCell = table.querySelector('thead th.results-checkbox-col');
    var proxy = null;
    if (selectAll && headCell) {
        proxy = document.createElement('input');
        proxy.type = 'checkbox';
        proxy.setAttribute('aria-label', 'Select all rows on this page');
        proxy.title = 'Select all';
        headCell.appendChild(proxy);
        proxy.addEventListener('change', function () {
            selectAll.checked = proxy.checked;
            fire(selectAll, 'change');
        });
    }

    var boxes = {};
    document.querySelectorAll('[data-vd-sum]').forEach(function (el) {
        boxes[el.getAttribute('data-vd-sum')] = el;
    });

    function money(n) {
        return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function refresh() {
        var pieces = 0, carats = 0, amount = 0, rapAmount = 0, rapTotal = 0;
        var rows = table.querySelectorAll('.memo-row-select');
        var ticked = 0;
        rows.forEach(function (cb) {
            if (!cb.checked) {
                return;
            }
            ticked++;
            var w = parseFloat(cb.getAttribute('data-weight')) || 0;
            var a = parseFloat(cb.getAttribute('data-amount')) || 0;
            var r = parseFloat(cb.getAttribute('data-rap')) || 0;
            pieces++;
            carats += w;
            amount += a;
            if (r > 0 && a > 0) {
                rapTotal += r;
                rapAmount += a;
            }
        });
        if (boxes.pieces) { boxes.pieces.textContent = String(pieces); }
        if (boxes.carats) { boxes.carats.textContent = carats.toFixed(2); }
        if (boxes.disc) { boxes.disc.textContent = (rapTotal > 0 ? ((rapAmount / rapTotal - 1) * 100) : 0).toFixed(2) + '%'; }
        if (boxes.ppc) { boxes.ppc.textContent = money(carats > 0 ? amount / carats : 0); }
        if (boxes.total) { boxes.total.textContent = money(amount); }
        if (proxy) {
            proxy.checked = rows.length > 0 && ticked === rows.length;
            proxy.indeterminate = ticked > 0 && ticked < rows.length;
        }
    }

    // memo_actions.js ticks rows without events (Select All, Clear,
    // remembered ticks), so look again after every change or click.
    var later = function () { window.setTimeout(refresh, 0); };
    document.addEventListener('change', later);
    document.addEventListener('click', later);
    window.addEventListener('pageshow', later);
    refresh();
    later();
})();
