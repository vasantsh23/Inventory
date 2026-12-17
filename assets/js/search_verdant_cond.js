/*
 * assets/js/search_verdant_cond.js — "Verdant-cond" Diamond Search: shrinks
 * the whole form (CSS zoom) just enough for it to fit the browser window,
 * bottom Search button included, so the page needs no scrolling — and the
 * page footer too when that still leaves the form a comfortable size.
 * Re-fits when the window is resized or More filters is opened / closed.
 * Phones (720px wide or less) keep the normal scrolling page.
 */
(function () {
    'use strict';
    var form = document.querySelector('body.vd-cond .vd-form');
    if (!form) {
        return;
    }
    var MIN_WITH_FOOTER = 0.72; // smallest size worth shrinking to so the footer fits too
    var MIN = 0.55;             // never smaller than this

    function fit() {
        form.style.zoom = '';
        if (window.innerWidth <= 720) {
            return;
        }
        var rect = form.getBoundingClientRect();
        var top = rect.top + window.scrollY;
        var height = rect.height;
        var below = document.documentElement.scrollHeight - (top + height); // page footer etc.
        var room = window.innerHeight - top - 6;
        if (height <= room - below) {
            return; // fits already
        }
        var z = (room - below) / height;
        if (z < MIN_WITH_FOOTER) {
            z = room / height; // keep the form itself on screen; the footer may need a scroll
        }
        if (z < 1) {
            form.style.zoom = String(Math.max(MIN, Math.floor(z * 1000) / 1000));
        }
    }

    var timer = null;
    function later() {
        window.clearTimeout(timer);
        timer = window.setTimeout(fit, 60);
    }
    window.addEventListener('resize', later);
    window.addEventListener('load', fit);
    var more = document.getElementById('dsAdvancedToggleBtn');
    if (more) {
        more.addEventListener('click', later);
    }
    var toggle = document.querySelector('.vd-toggle');
    if (toggle) {
        toggle.addEventListener('click', later); // Colorless / Fancy changes the height
    }
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(fit);
    }
    fit();
})();
