/*
 * Shop header on the site pages (includes/osj_chrome.php): the mobile
 * menu drawer and closing the currency menu — the same behaviour as on
 * the jewellery pages (os-jewelry/assets/js/store.js), nothing else.
 */
(function () {
    'use strict';
    var root = document.querySelector('.osj-chrome');
    if (!root) { return; }
    var drawer = document.getElementById('menuDrawer');
    var overlay = document.querySelector('.osj-chrome [data-overlay]');
    function open() {
        if (!drawer) { return; }
        drawer.classList.add('is-open'); drawer.setAttribute('aria-hidden', 'false');
        if (overlay) { overlay.classList.add('is-open'); }
        document.documentElement.style.overflow = 'hidden';
    }
    function close() {
        if (!drawer) { return; }
        drawer.classList.remove('is-open'); drawer.setAttribute('aria-hidden', 'true');
        if (overlay) { overlay.classList.remove('is-open'); }
        document.documentElement.style.overflow = '';
    }
    document.querySelectorAll('[data-drawer-open="menu"]').forEach(function (b) { b.addEventListener('click', open); });
    if (drawer) { drawer.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', close); }); }
    if (overlay) { overlay.addEventListener('click', close); }
    var cur = document.querySelector('.osj-chrome [data-currency]');
    document.addEventListener('click', function (e) { if (cur && cur.open && !cur.contains(e.target)) { cur.open = false; } });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { close(); if (cur) { cur.open = false; } }
    });
})();
