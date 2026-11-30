/* Product page: metal/karat swatches, carat & style-type options (switch style number without reload),
   gallery, "Add to enquiry", modals, quick question / appointment forms, recently viewed. */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var P = window.PRODUCT;
  var St = window.Store;
  if (!P || !St) return;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var root = $('#product');
  var METAL_SLUG = { 'Yellow Gold': 'yellow', 'White Gold': 'white', 'Rose Gold': 'rose' };

  var byStyle = {};
  P.styles.forEach(function (s) { byStyle[s.style] = s; });
  var variants = {};
  P.variants.forEach(function (v) { variants[v.id] = v; });
  var style = byStyle[P.selected];
  var variant = variants[P.variant];
  var qualities = {};
  (P.qualities || []).forEach(function (q) { qualities[q.id] = q; });
  var quality = P.quality;
  function priceOf(s, k) { var row = s.prices[k] || {}; return row[quality] != null ? row[quality] : row[Object.keys(row)[0]]; }

  function money(n) { return St.money(n); }   // EUR amount → visitor's currency
  function ct(v) { return String(Math.round(v * 100) / 100); }
  function setText(sel, text) { $$(sel).forEach(function (el) { el.textContent = text; }); }
  function sku() { return style.style + '-' + variant.metal.charAt(0) + 'G' + variant.karat.slice(0, 2); }

  /* ---------------- price / labels for the current style + variant ---------------- */
  function paint() {
    if (P.priceMode !== 'hidden') setText('[data-price]', money(priceOf(style, variant.karat)));
    setText('[data-sel-variant]', variant.title);
    setText('[data-sel-grams]', ' ' + style.grams[variant.karat].toFixed(2) + ' Grams');
    setText('[data-sku]', sku());
    setText('[data-style-no]', style.style);
    root.setAttribute('data-metal', METAL_SLUG[variant.metal]);
    document.body.setAttribute('data-metal', METAL_SLUG[variant.metal]);
    $$('.swatch').forEach(function (s) {
      var input = $('input', s), on = input.value === variant.id;
      s.classList.toggle('is-active', on); input.checked = on;
    });
    var sel = $('[data-sticky-variant]'); if (sel) sel.value = variant.id;
    $$('[data-variant-row]').forEach(function (r) {
      var v = variants[r.getAttribute('data-variant-row')];
      r.classList.toggle('is-current', v.id === variant.id);
      var g = $('[data-row-grams]', r); if (g) g.textContent = style.grams[v.karat].toFixed(2) + ' g';
      var p = $('[data-row-price]', r); if (p) p.textContent = money(priceOf(style, v.karat));
    });
    setText('[data-compare-carat]', ct(style.carats));
    if (qualities[quality]) setText('[data-quality-label]', qualities[quality].name);
    $$('[data-quality]').forEach(function (b) {
      var on = +b.getAttribute('data-quality') === +quality;
      b.classList.toggle('is-active', on); b.setAttribute('aria-checked', on ? 'true' : 'false');
    });
  }
  $$('[data-quality]').forEach(function (b) {
    b.addEventListener('click', function () { quality = +b.getAttribute('data-quality'); paint(); });
  });

  function selectVariant(id) {
    if (!variants[id]) return;
    variant = variants[id];
    paint();
    document.dispatchEvent(new CustomEvent('variant:changed', { detail: { variant: { colour: variant.metal, karat: variant.karat } } }));
  }
  $$('.swatch input').forEach(function (i) { i.addEventListener('change', function () { selectVariant(i.value); }); });
  var stickySel = $('[data-sticky-variant]');
  if (stickySel) stickySel.addEventListener('change', function () { selectVariant(stickySel.value); });

  /* ---------------- style number (carat / style type / length) ---------------- */
  function sameX(x) { return P.styles.filter(function (s) { return s.xtype === x; }); }

  function renderCarats() {
    var block = $('[data-carat-block]'), list = $('[data-carat-list]');
    if (!block || !list) return;
    var opts = sameX(style.xtype);
    block.hidden = opts.length < 2;
    list.innerHTML = '';
    opts.forEach(function (o) {
      var a = document.createElement('a');
      a.href = o.url; a.className = 'more-option more-option--pill' + (o.style === style.style ? ' is-active' : '');
      a.setAttribute('data-style', o.style);
      a.innerHTML = '<span class="more-option__label"></span>';
      a.firstChild.textContent = ct(o.carats) + ' ct';
      list.appendChild(a);
    });
    setText('[data-carat-label]', ct(style.carats) + ' ct');
  }

  function renderWeights() {
    var w = $('[data-weights]'); if (!w) return;
    w.textContent = 'Center Diamond Carats: ' + ct(style.carats) + ' ct';
    if (style.total && style.total !== style.carats) {
      w.appendChild(document.createElement('br'));
      w.appendChild(document.createTextNode('Total Carats: ' + ct(style.total) + ' ct'));
    }
    setText('[data-spec-carat]', ct(style.carats) + ' ct');
    setText('[data-spec-total]', style.total ? ct(style.total) + ' ct' : '—');
    setText('[data-spec-xtype]', style.xlabel);
    setText('[data-spec-grams]', '10K ' + style.grams['10K'].toFixed(2) + ' g · 14K ' + style.grams['14K'].toFixed(2) + ' g · 18K ' + style.grams['18K'].toFixed(2) + ' g');
    setText('[data-setting]', (style.setting || '—').toUpperCase());
    setText('[data-setting-plain]', style.setting || '—');
    setText('[data-xtype-label]', style.xlabel);
    $$('[data-xtype]').forEach(function (a) { a.classList.toggle('is-active', a.getAttribute('data-xtype') === style.xtype); });
  }

  /* gallery: photos of the current style (+ 360 / video of the style the page was opened with) */
  var thumbs = $('[data-thumbs]'), slides = $('[data-slides]');
  function buildGallery() {
    var keepSpecial = style.style === P.initial;
    // 360° / video belong to the style the page was opened with: hide them for other styles
    $$('.thumb', thumbs).forEach(function (t) { if (t.hasAttribute('data-special')) t.hidden = !keepSpecial; else t.remove(); });
    $$('.slide', slides).forEach(function (s) { if (s.hasAttribute('data-special')) { s.hidden = !keepSpecial; s.classList.remove('is-active'); } else s.remove(); });
    var zoomBtn = $('.gallery__zoom', slides);
    var firstSpecialThumb = $('.thumb[data-special]', thumbs), firstSpecialSlide = $('.slide[data-special]', slides);
    style.images.forEach(function (im, i) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'thumb' + (i === 0 ? ' is-active' : ''); b.setAttribute('data-index', i);
      b.setAttribute('aria-label', 'Photo ' + (i + 1));
      var ti = document.createElement('img'); ti.src = im.t; ti.alt = ''; ti.width = 52; ti.height = 52; ti.setAttribute('data-tone', im.tone);
      b.appendChild(ti);
      // first photo goes before the 360° / video items, the others after them (same order as the server renders)
      thumbs.insertBefore(b, i === 0 ? firstSpecialThumb : null);
      var s = document.createElement('div');
      s.className = 'slide' + (i === 0 ? ' is-active' : ''); s.setAttribute('data-index', i);
      var si = document.createElement('img'); si.src = im.l; si.alt = im.alt || (P.title + ' – photo ' + (i + 1)); si.width = 1000; si.height = 1000;
      si.setAttribute('data-tone', im.tone);
      s.appendChild(si); slides.insertBefore(s, i === 0 && firstSpecialSlide ? firstSpecialSlide : zoomBtn);
    });
    // renumber in DOM order so thumbs and slides stay paired
    $$('.thumb', thumbs).forEach(function (t, n) { t.setAttribute('data-index', n); });
    $$('.slide', slides).forEach(function (s, n) { s.setAttribute('data-index', n); });
    var first = style.images[0];
    if (first) {
      $$('[data-sticky-img], [data-zoom-img]').forEach(function (img) { img.src = img.hasAttribute('data-zoom-img') ? first.l : first.t; img.setAttribute('data-tone', first.tone); });
    }
  }

  function selectStyle(no, push) {
    var s = byStyle[no];
    if (!s || s === style) return;
    style = s;
    renderCarats(); renderWeights(); buildGallery(); paint();
    if (push) history.replaceState({ style: no }, '', s.url);
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-carat-list] [data-style]');
    if (a) { e.preventDefault(); selectStyle(a.getAttribute('data-style'), true); return; }
    var x = e.target.closest('[data-xtype]');
    if (x) {
      e.preventDefault();
      var opts = sameX(x.getAttribute('data-xtype'));
      if (!opts.length) return;
      // keep the carat as close as possible
      var best = opts.reduce(function (a, b) { return Math.abs(b.carats - style.carats) < Math.abs(a.carats - style.carats) ? b : a; });
      selectStyle(best.style, true);
    }
  });

  /* ---------------- gallery thumbs ---------------- */
  function showSlide(i) {
    $$('.thumb', thumbs).forEach(function (t) { t.classList.toggle('is-active', t.getAttribute('data-index') === String(i)); });
    $$('.slide', slides).forEach(function (s) {
      var on = s.getAttribute('data-index') === String(i);
      s.classList.toggle('is-active', on);
      var v = $('video', s); if (v && !on) v.pause();
    });
    var img = $('.slide.is-active img', slides), z = $('[data-zoom-img]');
    if (img && z) { z.src = img.src; z.setAttribute('data-tone', img.getAttribute('data-tone') || 'white'); }
  }
  thumbs.addEventListener('click', function (e) { var t = e.target.closest('.thumb'); if (t) showSlide(t.getAttribute('data-index')); });

  /* ---------------- quantity ---------------- */
  var qty = $('[data-qty-input]');
  $$('[data-qty]').forEach(function (b) {
    b.addEventListener('click', function () {
      qty.value = Math.max(1, Math.min(99, (parseInt(qty.value, 10) || 1) + parseInt(b.getAttribute('data-qty'), 10)));
    });
  });

  /* ---------------- add to enquiry ---------------- */
  function add(goToList, btn) {
    if (btn) btn.disabled = true;
    return St.api('api/enquiry/add', { style_no: style.style, metal: variant.metal, karat: variant.karat, quality: quality, qty: parseInt(qty.value, 10) || 1 })
      .then(function (s) {
        St.renderEnquiry(s);
        if (goToList) { location.href = window.STORE.enquiryUrl; return; }
        St.bump(); St.toast('Added to your enquiry: ' + variant.title + ', ' + ct(style.carats) + ' ct' + (qualities[quality] && P.qualities.length > 1 ? ', ' + qualities[quality].name : ''));
      })
      .catch(function () { St.toast('Could not add this piece – please try again'); })
      .then(function () { if (btn) btn.disabled = false; });
  }
  $$('[data-add-enquiry]').forEach(function (b) { b.addEventListener('click', function () { add(false, b); }); });
  var now = $('[data-enquire-now-style]');
  if (now) now.addEventListener('click', function () { add(true, now); });

  /* ---------------- modals ---------------- */
  var lastFocus = null;
  function openModal(name) {
    var m = $('#modal-' + name); if (!m) return;
    lastFocus = document.activeElement;
    m.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    var f = $('input:not([type=hidden]):not([tabindex="-1"]), button', m); if (f) f.focus();
  }
  function closeModals() {
    var open = $$('.modal.is-open'); if (!open.length) return;
    open.forEach(function (m) { m.classList.remove('is-open'); });
    document.body.style.overflow = '';
    if (lastFocus) lastFocus.focus();
  }
  $$('[data-modal-open]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); openModal(b.getAttribute('data-modal-open')); });
  });
  $$('[data-modal-close]').forEach(function (b) { b.addEventListener('click', closeModals); });
  $$('.modal').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m) closeModals(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeModals(); });

  /* ---------------- share ---------------- */
  $$('[data-share]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      var url = location.href;
      if (navigator.share) { navigator.share({ title: P.title, url: url }).catch(function () {}); return; }
      if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { St.toast('Link copied'); }, function () { St.toast(url); });
      else St.toast(url);
    });
  });

  /* ---------------- quick forms (question / appointment) ---------------- */
  var token = P.formToken;
  $$('[data-quick-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var errBox = $('[data-form-error]', form);
      errBox.hidden = true;
      if (!form.checkValidity()) {
        var bad = $(':invalid', form);
        errBox.textContent = bad && bad.name === 'consent' ? 'Please tick the box to agree.' : 'Please fill in the required fields.';
        errBox.hidden = false; if (bad) bad.focus();
        return;
      }
      var data = { _token: token, type: form.getAttribute('data-quick-form'), style_no: style.style, metal: variant.metal, karat: variant.karat, quality: quality };
      $$('input, select, textarea', form).forEach(function (el) {
        if (!el.name) return;
        data[el.name] = el.type === 'checkbox' ? (el.checked ? '1' : '') : el.value;
      });
      var btn = $('button[type=submit]', form); btn.disabled = true;
      St.api('api/question', data).then(function (r) {
        token = r.token || token;
        var msg = document.createElement('div');
        msg.className = 'form-success';
        msg.innerHTML = '<strong>Thank you!</strong><p></p>';
        msg.querySelector('p').textContent = (data.type === 'appointment'
          ? 'Your appointment request has been sent. We will confirm the time by e-mail.'
          : 'Your question has been sent. We reply within one working day.') + ' Reference: ' + r.reference;
        form.replaceWith(msg);
      }).catch(function (err) {
        errBox.textContent = err.message || 'Something went wrong – please try again.';
        errBox.hidden = false;
        if (err.data && err.data.token) token = err.data.token;
        btn.disabled = false;
      });
    });
  });

  /* ---------------- sticky bar ---------------- */
  var sticky = $('[data-sticky]'), mainBtn = $('.buy [data-add-enquiry]');
  if (sticky && mainBtn && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      var en = entries[0];
      sticky.classList.toggle('is-visible', !en.isIntersecting && en.boundingClientRect.top < 0);
      document.body.classList.toggle('has-sticky', sticky.classList.contains('is-visible'));
    }).observe(mainBtn);
  }

  /* ---------------- recently viewed (this browser only) ---------------- */
  (function () {
    var KEY = 'recently-viewed', list = [];
    try { list = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { list = []; }
    var others = list.filter(function (r) { return r.url !== P.recent.url; });
    var box = $('[data-recent]'), grid = $('[data-recent-list]');
    if (box && grid && others.length) {
      others.slice(0, 4).forEach(function (r) {
        var a = document.createElement('a'); a.className = 'card'; a.href = r.url;
        a.innerHTML = '<div class="card__img"><img alt="" width="500" height="500" loading="lazy"></div>' +
          '<div class="card__body"><span class="card__style"></span><span class="card__title"></span><span class="card__price"></span></div>';
        if (r.img) $('img', a).src = r.img;
        $('.card__style', a).textContent = r.style || '';
        $('.card__title', a).textContent = r.title;
        $('.card__price', a).textContent = r.from ? 'From ' + r.from : '';
        grid.appendChild(a);
      });
      box.hidden = false;
    }
    var entry = { url: P.recent.url, title: P.recent.title, img: P.recent.img, style: P.recent.style, from: P.from };
    try { localStorage.setItem(KEY, JSON.stringify([entry].concat(others).slice(0, 12))); } catch (e) {}
  })();

  renderCarats();
  // colour picked in the listing "Color" filter → open the product in that metal (18K)
  var pref = St.metal && St.metal();
  if (pref && variants[pref + '-gold-18k'] && variant.metal !== variants[pref + '-gold-18k'].metal) selectVariant(pref + '-gold-18k');
  else paint();
});
