/*
 * assets/js/search_ishtara.js — "Ishtara" layout, Results and View Cart:
 * a Select All tick box in the table's first header cell, mirroring
 * #memoSelectAll (which memo_actions.js drives). Ticked / part-ticked
 * state is refreshed after every change or click, because rows are also
 * ticked without events (Select All, Clear selection, remembered ticks).
 */
(function () {
    'use strict';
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
    var later = function () { window.setTimeout(refresh, 0); };
    document.addEventListener('change', later);
    document.addEventListener('click', later);
    window.addEventListener('pageshow', later);
    later();
})();
