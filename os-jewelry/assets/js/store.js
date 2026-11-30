/* Orion Snow storefront: menu, tabs, search, live filters, enquiry selection. No dependencies. */
(function () {
  'use strict';
  var S = window.STORE || { base: '', enquiryUrl: 'enquiry' };
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
  var store = function (type) {
    try { var s = window[type]; s.setItem('__t', '1'); s.removeItem('__t'); return s; } catch (e) { return null; }
  };
  var session = store('sessionStorage'), local = store('localStorage');

  /* prices: everything is EUR; the chosen display currency only converts (EUR × rate) */
  // same format as Pricing::money(): EUR €1.234,56 · others symbol + 1,234.56 with the currency's decimals
  var CUR = S.currency || { code: 'EUR', rate: 1, symbol: '€', decimals: 2 };
  function fmt(eur, decimals) {
    var isEur = CUR.code === 'EUR';
    var d = decimals == null ? (isEur ? 2 : CUR.decimals) : Math.min(decimals, CUR.decimals);
    var parts = (eur * CUR.rate).toFixed(d).split('.');
    var thousands = isEur ? '.' : ',', dec = isEur ? ',' : '.';
    var s = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousands) + (d ? dec + parts[1] : '');
    if (isEur) return '€' + s;
    return CUR.symbol + (/\p{L}$/u.test(CUR.symbol) ? ' ' : '') + s;
  }

  function api(path, body) {
    var opts = { method: body ? 'POST' : 'GET', credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } };
    if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    return fetch(S.base + '/' + path, opts).then(function (r) {
      return r.json().then(function (d) {
        if (!r.ok) { var err = new Error(d.error || 'Request failed'); err.data = d; throw err; }
        return d;
      });
    });
  }

  var toastTimer;
  function toast(msg) {
    var t = $('#toast'); if (!t) return;
    t.textContent = msg; t.classList.add('is-visible');
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove('is-visible'); }, 2600);
  }

  /* ---------------- overlay, mobile menu drawer, filter drawer ---------------- */
  var overlay = $('[data-overlay]');
  var openPanel = null;
  function openLayer(el) {
    closeLayer();
    openPanel = el; el.classList.add('is-open'); el.setAttribute('aria-hidden', 'false');
    if (overlay) overlay.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    var f = el.querySelector('button, a, input'); if (f) f.focus({ preventScroll: true });
  }
  function closeLayer() {
    if (!openPanel) return;
    openPanel.classList.remove('is-open');
    if (openPanel.id === 'menuDrawer') openPanel.setAttribute('aria-hidden', 'true');
    openPanel = null;
    if (overlay) overlay.classList.remove('is-open');
    document.body.style.overflow = '';
  }
  $$('[data-drawer-open="menu"]').forEach(function (b) { b.addEventListener('click', function () { openLayer($('#menuDrawer')); }); });
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeLayer); });
  if (overlay) overlay.addEventListener('click', closeLayer);
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    closeLayer(); closeEnqPanel();
  });

  /* ---------------- tabs (home collections) ---------------- */
  $$('[data-tabs]').forEach(function (list) {
    var tabs = $$('[role=tab]', list);
    function select(tab) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1;
        var p = document.getElementById(t.getAttribute('aria-controls')); if (p) p.hidden = !on;
      });
    }
    tabs.forEach(function (t, i) {
      t.tabIndex = t.classList.contains('is-active') ? 0 : -1;
      t.addEventListener('click', function () { select(t); });
      t.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        var n = tabs[(i + d + tabs.length) % tabs.length]; select(n); n.focus();
      });
    });
  });

  /* ---------------- header search → all jewellery with the term ---------------- */
  var ALL_PATH = S.base + '/jewellery/all';
  $$('[data-search-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = (form.querySelector('input').value || '').trim();
      if (session) session.setItem('filters:' + ALL_PATH, JSON.stringify({ filters: q ? { q: q } : {}, sort: 'featured' }));
      if (location.pathname === ALL_PATH && shop) { shop.setSearch(q); return; }
      location.href = ALL_PATH;
    });
  });

  /* ---------------- enquiry selection ---------------- */
  var fab = $('[data-enquiry-fab]');
  var enqPanel = $('#enqPanel');
  var enqToggle = $('[data-enq-panel-toggle]');

  function renderEnquiry(state) {
    $$('[data-enquiry-count]').forEach(function (el) {
      el.textContent = state.count;
      if (el.classList.contains('badge')) el.hidden = state.count === 0;
    });
    $$('.hicon[aria-label^="Enquiry"]').forEach(function (a) { a.setAttribute('aria-label', 'Enquiry list (' + state.count + ' items)'); });
    if (fab) fab.classList.toggle('has-items', state.count > 0);
    var ids = (state.design_ids || []).map(String);
    $$('.pcard[data-design]').forEach(function (card) {
      var on = ids.indexOf(card.getAttribute('data-design')) !== -1;
      card.classList.toggle('is-selected', on);
      var cb = card.querySelector('[data-enquiry-toggle]'); if (cb) cb.checked = on;
    });
    var list = $('[data-enquiry-list]');
    if (!list) return;
    list.innerHTML = '';
    if (!state.items.length) {
      var li = document.createElement('li'); li.className = 'enq-fab__empty'; li.style.display = 'block';
      li.textContent = 'No pieces selected yet. Tick “Select for enquiry” on any product.';
      list.appendChild(li); return;
    }
    state.items.forEach(function (it) {
      var li = document.createElement('li');
      var img = document.createElement('img'); img.alt = ''; img.width = 48; img.height = 48; if (it.thumb) img.src = it.thumb;
      var info = document.createElement('div');
      var a = document.createElement('a'); a.href = it.url; a.textContent = it.title;
      var small = document.createElement('small'); small.textContent = it.style_no + ' · ' + it.options;
      info.appendChild(a); info.appendChild(small);
      var rm = document.createElement('button'); rm.type = 'button'; rm.setAttribute('aria-label', 'Remove ' + it.title);
      rm.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>';
      rm.addEventListener('click', function () {
        api('api/enquiry/remove', { key: it.key }).then(function (s) { renderEnquiry(s); toast('Removed from your enquiry'); }).catch(function () { toast('Could not update the enquiry list'); });
      });
      li.appendChild(img); li.appendChild(info); li.appendChild(rm);
      list.appendChild(li);
    });
  }
  function bump() { if (!fab) return; fab.classList.remove('bump'); void fab.offsetWidth; fab.classList.add('bump'); }

  function closeEnqPanel() {
    if (!enqPanel || enqPanel.hidden) return;
    enqPanel.hidden = true; if (enqToggle) enqToggle.setAttribute('aria-expanded', 'false');
  }
  if (enqToggle && enqPanel) {
    var loaded = false;
    enqToggle.addEventListener('click', function () {
      var open = enqPanel.hidden;
      enqPanel.hidden = !open; enqToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open && !loaded) { loaded = true; api('api/enquiry').then(renderEnquiry).catch(function () { loaded = false; }); }
    });
    $$('[data-enq-panel-close]').forEach(function (b) { b.addEventListener('click', closeEnqPanel); });
    document.addEventListener('click', function (e) { if (fab && !fab.contains(e.target)) closeEnqPanel(); });
  }

  /* metal colour chosen in the "Color" filter (kept for the visit; also used on product pages) */
  var METAL_NAMES = { yellow: 'Yellow Gold', white: 'White Gold', rose: 'Rose Gold' };
  function chosenMetal() { var m = session && session.getItem('metal'); return METAL_NAMES[m] ? m : ''; }

  function setDesign(id, checked) {
    var body = { design_id: Number(id), checked: checked };
    if (chosenMetal()) body.metal = METAL_NAMES[chosenMetal()];
    return api('api/enquiry/toggle', body).then(function (s) { renderEnquiry(s); return s; });
  }
  document.addEventListener('change', function (e) {
    var cb = e.target.closest && e.target.closest('[data-enquiry-toggle]');
    if (!cb) return;
    var on = cb.checked;
    setDesign(cb.value, on).then(function () {
      bump(); toast(on ? 'Added to your enquiry list' : 'Removed from your enquiry list');
    }).catch(function () { cb.checked = !on; toast('Could not update the enquiry list'); });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-enquire-now]');
    if (!b) return;
    b.disabled = true;
    setDesign(b.getAttribute('data-enquire-now'), true)
      .then(function () { location.href = S.enquiryUrl; })
      .catch(function () { b.disabled = false; toast('Could not add this piece'); });
  });
  /* currency menu (a <details> element): close on outside click / Escape */
  var curMenu = $('[data-currency]');
  if (curMenu) {
    // search in "All currencies"
    var curSearch = $('[data-currency-search]', curMenu), curNone = $('[data-currency-none]', curMenu);
    if (curSearch) {
      curSearch.addEventListener('input', function () {
        var q = curSearch.value.trim().toLowerCase(), shown = 0;
        $$('[data-currency-list] [data-search]', curMenu).forEach(function (b) {
          var on = !q || b.getAttribute('data-search').indexOf(q) !== -1;
          b.hidden = !on; if (on) shown++;
        });
        if (curNone) curNone.hidden = shown > 0;
      });
      // Enter in the search box picks the first match instead of submitting the first button of the form
      curSearch.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        var first = $$('[data-currency-list] [data-search]', curMenu).filter(function (b) { return !b.hidden; })[0];
        if (first) first.click();
      });
    }
    curMenu.addEventListener('toggle', function () { if (curMenu.open && curSearch && window.innerWidth > 600) curSearch.focus({ preventScroll: true }); });
    document.addEventListener('click', function (e) { if (curMenu.open && !curMenu.contains(e.target)) curMenu.open = false; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && curMenu.open) { curMenu.open = false; $('summary', curMenu).focus(); } });
  }

  window.Store = { api: api, toast: toast, renderEnquiry: function (s) { renderEnquiry(s); }, bump: bump, metal: chosenMetal, money: fmt };

  /* ---------------- enquiry page: live changes to the selected pieces ---------------- */
  var enqPage = $('[data-enquiry-page]');
  if (enqPage) {
    var totalEl = $('[data-enq-total]', enqPage);
    var euro = function (n) { return fmt(n); };
    var recalc = function () {
      var sum = 0;
      $$('[data-enq-item]', enqPage).forEach(function (li) {
        var prices = JSON.parse(li.getAttribute('data-prices') || '{}');
        var k = $('[data-enq-field=karat]', li).value, q = Math.max(1, Math.min(99, parseInt($('[data-enq-field=qty]', li).value, 10) || 1));
        var qf = $('[data-enq-field=quality]', li), row = prices[k] || {}, keys = Object.keys(row);
        var unit = qf && row[qf.value] != null ? row[qf.value] : (keys.length ? row[keys[0]] : 0);
        var line = unit * q; sum += line;
        var p = $('[data-enq-price]', li); if (p) p.textContent = euro(line);
        li.setAttribute('data-metal', { 'Yellow Gold': 'yellow', 'White Gold': 'white', 'Rose Gold': 'rose' }[$('[data-enq-field=metal]', li).value] || 'yellow');
      });
      if (totalEl) totalEl.textContent = euro(sum);
      var empty = !$('[data-enq-item]', enqPage);
      var emptyBox = $('[data-enq-empty]', enqPage); if (emptyBox) emptyBox.hidden = !empty;
      var foot = $('[data-enq-foot]', enqPage); if (foot) foot.hidden = empty;
    };
    var saveTimers = {};
    var save = function (li) {
      var key = li.getAttribute('data-enq-item');
      var body = { key: key };
      $$('[data-enq-field]', li).forEach(function (f) { body[f.getAttribute('data-enq-field')] = f.value; });
      api('api/enquiry/update', body).then(function (s) {
        // metal/karat change the item key: rename the fields so a later form post still matches
        if (s.key && s.key !== key) {
          var merged = $('[data-enq-item="' + (window.CSS && CSS.escape ? CSS.escape(s.key) : s.key) + '"]', enqPage);
          if (merged && merged !== li) { location.reload(); return; }   // two lines merged into one
          li.setAttribute('data-enq-item', s.key);
          $$('[name^="items["]', li).forEach(function (f) { f.name = f.name.replace(/^items\[[^\]]*\]/, 'items[' + s.key + ']'); });
          var rm = $('[data-enq-remove]', li); if (rm) rm.value = s.key;
        }
        renderEnquiry(s);
      }).catch(function () { toast('Could not save the change'); });
    };
    enqPage.addEventListener('change', function (e) {
      var li = e.target.closest('[data-enq-item]'); if (!li || !e.target.hasAttribute('data-enq-field')) return;
      recalc(); save(li);
    });
    enqPage.addEventListener('input', function (e) {
      var li = e.target.closest('[data-enq-item]'); if (!li || !e.target.hasAttribute('data-enq-field')) return;
      recalc();
      var k = li.getAttribute('data-enq-item');
      clearTimeout(saveTimers[k]); saveTimers[k] = setTimeout(function () { save(li); }, 600);
    });
    enqPage.addEventListener('click', function (e) {
      var b = e.target.closest('[data-enq-remove]'); if (!b) return;
      e.preventDefault();
      var li = b.closest('[data-enq-item]');
      li.classList.add('is-removing');
      api('api/enquiry/remove', { key: li.getAttribute('data-enq-item') }).then(function (s) {
        li.remove(); recalc(); renderEnquiry(s); toast('Removed from your enquiry');
      }).catch(function () { li.classList.remove('is-removing'); toast('Could not remove this piece'); });
    });
    enqPage.addEventListener('submit', function (e) {
      var btn = $('[data-enq-send]', enqPage);
      if (e.submitter && e.submitter !== btn) return;
      // simple client-side check before posting (the server validates again)
      var firstBad = null;
      ['name', 'email'].forEach(function (n) { var f = enqPage.elements[n]; if (!firstBad && f && !f.checkValidity()) firstBad = f; });
      var c = enqPage.elements.consent; if (!firstBad && c && !c.checked) firstBad = c;
      if (firstBad) {
        e.preventDefault();
        firstBad.setAttribute('aria-invalid', 'true'); firstBad.focus();
        toast(firstBad === c ? 'Please tick the box to agree' : 'Please fill in your name and a valid e-mail');
        return;
      }
      if (btn) { btn.disabled = true; btn.lastChild.textContent = ' Sending…'; }
    });
  }

  // Back/forward cache can show stale checkboxes – resync on show.
  window.addEventListener('pageshow', function (e) { if (e.persisted) api('api/enquiry').then(renderEnquiry).catch(function () {}); });

  /* ---------------- live filters (archive pages) ---------------- */
  var shop = null;
  var root = $('[data-shop]');
  if (root) shop = initShop(root);

  function initShop(root) {
    var scope = JSON.parse(root.getAttribute('data-scope') || '{"type":"all"}');
    var sidebar = $('[data-filters]', root);
    var grid = $('[data-grid]', root);
    var qInput = $('[data-filter-q]', root);
    var sortSel = $('[data-sort]', root);
    var moreBtn = $('[data-load-more]', root);
    var emptyEl = $('[data-empty]', root);
    var chipsEl = $('[data-active-chips]', root);
    var priceBox = $('[data-price-range]', root);
    var key = 'filters:' + location.pathname;
    var page = 1, req = 0, timer;

    /* column toggle (remembered per browser) */
    function setCols(n) {
      grid.setAttribute('data-cols', n);
      $$('[data-cols]', $('.toolbar__cols', root) || root).forEach(function (b) {
        if (b === grid) return; b.classList.toggle('is-active', b.getAttribute('data-cols') === String(n));
      });
      if (local) local.setItem('grid-cols', n);
    }
    $$('.toolbar__cols [data-cols]', root).forEach(function (b) { b.addEventListener('click', function () { setCols(b.getAttribute('data-cols')); }); });
    if (local && local.getItem('grid-cols') === '3') setCols('3');

    /* price slider */
    var pMin = priceBox ? Number(priceBox.getAttribute('data-min')) : 0;
    var pMax = priceBox ? Number(priceBox.getAttribute('data-max')) : 0;
    var inMin = priceBox && $('[data-price-min]', priceBox), inMax = priceBox && $('[data-price-max]', priceBox);
    var slMin = priceBox && $('[data-price-slider=min]', priceBox), slMax = priceBox && $('[data-price-slider=max]', priceBox);
    var fill = priceBox && $('[data-price-fill]', priceBox);
    function paintPrice() {
      if (!priceBox) return;
      var a = Number(slMin.value), b = Number(slMax.value), span = (pMax - pMin) || 1;
      fill.style.left = ((a - pMin) / span * 100) + '%';
      fill.style.right = (100 - (b - pMin) / span * 100) + '%';
    }
    function setPrice(a, b) {
      if (!priceBox) return;
      a = Math.max(pMin, Math.min(isNaN(a) ? pMin : a, pMax));
      b = Math.max(pMin, Math.min(isNaN(b) ? pMax : b, pMax));
      if (a > b) { var t = a; a = b; b = t; }
      inMin.value = Math.round(a); inMax.value = Math.round(b); slMin.value = a; slMax.value = b; paintPrice();
    }
    if (priceBox) {
      [slMin, slMax].forEach(function (s) {
        s.addEventListener('input', function () {
          var a = Number(slMin.value), b = Number(slMax.value);
          if (a > b) { if (s === slMin) slMin.value = b; else slMax.value = a; }
          inMin.value = slMin.value; inMax.value = slMax.value; paintPrice();
        });
        s.addEventListener('change', function () { refresh(); });
      });
      [inMin, inMax].forEach(function (i) {
        i.addEventListener('change', function () { setPrice(Number(inMin.value), Number(inMax.value)); refresh(); });
      });
      paintPrice();
    }

    /* read the current state of the sidebar */
    function collect() {
      var f = {};
      $$('[data-facet]', sidebar).forEach(function (cb) {
        if (!cb.checked) return;
        var n = cb.getAttribute('data-facet'); (f[n] = f[n] || []).push(cb.value);
      });
      var q = qInput ? qInput.value.trim() : '';
      if (q) f.q = q;
      if (priceBox) {
        var a = Number(inMin.value), b = Number(inMax.value);
        if (a > pMin) f.price_min = a;
        if (b < pMax) f.price_max = b;
      }
      return f;
    }
    function apply(state) {
      var f = state.filters || {};
      $$('[data-facet]', sidebar).forEach(function (cb) {
        cb.checked = (f[cb.getAttribute('data-facet')] || []).indexOf(cb.value) !== -1;
      });
      if (qInput) qInput.value = f.q || '';
      if (priceBox) setPrice(f.price_min != null ? f.price_min : pMin, f.price_max != null ? f.price_max : pMax);
      if (sortSel && state.sort) sortSel.value = state.sort;
    }
    function isEmpty(f) { return Object.keys(f).length === 0; }

    function labelFor(cb) { var l = cb.closest('.check'); return l ? $('.check__label', l).textContent : cb.value; }
    // slider values are already in the display currency → format without converting again
    function money(n) { return fmt(Math.round(n) / CUR.rate, 0); }

    function renderChips(f) {
      if (!chipsEl) return;
      chipsEl.innerHTML = '';
      var chips = [];
      $$('[data-facet]', sidebar).forEach(function (cb) { if (cb.checked) chips.push({ text: labelFor(cb), off: function () { cb.checked = false; } }); });
      if (f.q) chips.push({ text: '“' + f.q + '”', off: function () { qInput.value = ''; } });
      $$('[data-color]', sidebar).forEach(function (cb) {
        if (cb.checked) chips.push({ text: METAL_NAMES[cb.value], off: function () { setColor(''); } });
      });
      if (f.price_min != null || f.price_max != null) {
        chips.push({ text: money(f.price_min != null ? f.price_min : pMin) + ' – ' + money(f.price_max != null ? f.price_max : pMax),
          off: function () { setPrice(pMin, pMax); } });
      }
      chipsEl.hidden = !chips.length;
      chips.forEach(function (c) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'chip';
        b.setAttribute('aria-label', 'Remove filter ' + c.text);
        b.innerHTML = '<span></span><svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6 6 18M6 6l12 12"/></svg>';
        b.firstChild.textContent = c.text;
        b.addEventListener('click', function () { c.off(); refresh(); });
        chipsEl.appendChild(b);
      });
      if (chips.length > 1) {
        var all = document.createElement('button'); all.type = 'button'; all.className = 'chip chip--clear'; all.textContent = 'Clear all';
        all.addEventListener('click', clearAll); chipsEl.appendChild(all);
      }
    }

    function updateFacets(facets) {
      $$('[data-facet-group]', sidebar).forEach(function (group) {
        var name = group.getAttribute('data-facet-group');
        var counts = facets[name] || {};
        $$('[data-facet]', group).forEach(function (cb) {
          var n = counts[cb.value] || 0;
          var label = cb.closest('.check');
          var c = $('[data-count]', label); if (c) c.textContent = '(' + n + ')';
          label.classList.toggle('is-zero', n === 0 && !cb.checked);
          cb.disabled = n === 0 && !cb.checked;
        });
      });
    }

    function totalLabel(n) { return 'There ' + (n === 1 ? 'is 1 result' : 'are ' + n + ' results') + ' in total'; }

    function refresh(append) {
      var f = collect();
      if (!append) page = 1;
      var sort = sortSel ? sortSel.value : 'featured';
      if (session) session.setItem(key, JSON.stringify({ filters: f, sort: sort, currency: CUR.code }));
      renderChips(f);
      var mine = ++req;
      grid.classList.add('is-loading');
      if (moreBtn) moreBtn.disabled = true;
      // the price filter is shown in the visitor's currency; the API works in EUR
      var sendF = {};
      Object.keys(f).forEach(function (k) { sendF[k] = f[k]; });
      if (sendF.price_min != null) sendF.price_min = Math.floor(sendF.price_min / CUR.rate);
      if (sendF.price_max != null) sendF.price_max = Math.ceil(sendF.price_max / CUR.rate);
      return api('api/products', { scope: scope, filters: sendF, sort: sort, page: page }).then(function (d) {
        if (mine !== req) return;
        if (append) grid.insertAdjacentHTML('beforeend', d.html); else grid.innerHTML = d.html;
        $$('[data-result-count]', root).forEach(function (el) { el.textContent = d.total; });
        $$('[data-total-label]', root).forEach(function (el) { el.textContent = totalLabel(d.total); });
        $$('[data-shown]', root).forEach(function (el) { el.textContent = d.shown; });
        var prog = $('[data-progress]', root); if (prog) prog.hidden = d.total === 0;
        if (emptyEl) emptyEl.hidden = d.total > 0;
        if (moreBtn) { moreBtn.hidden = d.page >= d.pages; moreBtn.disabled = false; }
        updateFacets(d.facets || {});
      }).catch(function () {
        if (mine === req) toast('Could not load products – please try again');
        if (moreBtn) moreBtn.disabled = false;
      }).then(function () { if (mine === req) grid.classList.remove('is-loading'); });
    }

    /* Color: one metal at a time; tints the photos (no products are hidden – every piece comes in all three) */
    function setColor(value) {
      $$('[data-color]', sidebar).forEach(function (cb) { cb.checked = cb.value === value; });
      if (value) root.setAttribute('data-metal', value); else root.removeAttribute('data-metal');
      if (session) { if (value) session.setItem('metal', value); else session.removeItem('metal'); }
    }
    sidebar.addEventListener('change', function (e) {
      if (!e.target.matches('[data-color]')) return;
      setColor(e.target.checked ? e.target.value : '');
      renderChips(collect());
    });
    if (chosenMetal()) setColor(chosenMetal());

    function clearAll() {
      setColor('');
      $$('[data-facet]', sidebar).forEach(function (cb) { cb.checked = false; });
      if (qInput) qInput.value = '';
      setPrice(pMin, pMax);
      refresh();
    }

    sidebar.addEventListener('change', function (e) { if (e.target.matches('[data-facet]')) refresh(); });
    if (qInput) {
      qInput.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(refresh, 350); });
      qInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); refresh(); } });
    }
    if (sortSel) sortSel.addEventListener('change', function () { refresh(); });
    if (moreBtn) moreBtn.addEventListener('click', function () { page++; refresh(true); });
    $$('[data-filters-clear]', root).forEach(function (b) { b.addEventListener('click', clearAll); });
    $$('[data-facet-more]', sidebar).forEach(function (b) {
      b.addEventListener('click', function () {
        var hidden = $$('.is-more', b.parentNode);
        var show = hidden.some(function (li) { return li.hidden; });
        hidden.forEach(function (li) { li.hidden = !show; });
        b.textContent = show ? 'Show less' : 'Show ' + hidden.length + ' more';
      });
    });
    $$('[data-filters-open]', root).forEach(function (b) { b.addEventListener('click', function () { openLayer(sidebar); }); });
    $$('[data-filters-close]', root).forEach(function (b) { b.addEventListener('click', closeLayer); });

    /* restore the last filters for this page (back button / header search) */
    var saved = null;
    try { saved = session && JSON.parse(session.getItem(key) || 'null'); } catch (e) { saved = null; }
    // a saved price range in another currency no longer fits the slider: drop it
    if (saved && saved.filters && (saved.currency || 'EUR') !== CUR.code) { delete saved.filters.price_min; delete saved.filters.price_max; }
    if (saved && (!isEmpty(saved.filters || {}) || (saved.sort && saved.sort !== 'featured'))) {
      apply(saved); refresh();
    } else {
      renderChips(collect());
    }

    return {
      setSearch: function (q) { if (qInput) qInput.value = q; refresh(); window.scrollTo({ top: root.offsetTop - 100, behavior: 'smooth' }); }
    };
  }
})();
