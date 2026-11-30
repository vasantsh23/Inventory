/* Orion Snow admin: menu, confirmations, bulk selection, filters, image drop zone. No dependencies. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* mobile sidebar */
  var side = $('#admSide'), shade = $('.adm-shade');
  function menu(open) { if (!side) return; side.classList.toggle('is-open', open); if (shade) shade.classList.toggle('is-open', open); }
  $$('[data-adm-menu]').forEach(function (b) { b.addEventListener('click', function () { menu(true); }); });
  $$('[data-adm-close]').forEach(function (b) { b.addEventListener('click', function () { menu(false); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') menu(false); });

  /* flash messages */
  $$('[data-flash-close]').forEach(function (b) { b.addEventListener('click', function () { b.parentNode.remove(); }); });

  /* confirmations: <form data-confirm="…"> or <button data-confirm="…"> */
  document.addEventListener('submit', function (e) {
    var f = e.target, btn = e.submitter;
    var msg = (btn && btn.getAttribute('data-confirm')) || f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    // bulk forms: need a selection and an action
    if (f.hasAttribute('data-bulk-form') && (!btn || !btn.hasAttribute('data-no-check'))) {
      var n = $$('[data-row-check]:checked', f).length;
      var act = $('[name=action]', f);
      if (!n) { e.preventDefault(); alert('Select at least one row first.'); return; }
      if (btn && btn.name === 'action') return;          // the button itself carries the action
      if (act && !act.value) { e.preventDefault(); alert('Choose an action.'); return; }
      if (act && /delete|trash|purge/.test(act.value) && !window.confirm('Apply "' + act.options[act.selectedIndex].text + '" to ' + n + ' item(s)?')) { e.preventDefault(); }
    }
  });

  /* bulk selection */
  $$('[data-bulk-form]').forEach(function (form) {
    var all = $('[data-check-all]', form), count = $('[data-selected-count]', form);
    function update() {
      var boxes = $$('[data-row-check]', form), on = boxes.filter(function (b) { return b.checked; }).length;
      if (count) count.textContent = on;
      if (all) { all.checked = on > 0 && on === boxes.length; all.indeterminate = on > 0 && on < boxes.length; }
      var extra = $('[data-bulk-extra]', form), act = $('[name=action]', form);
      if (extra && act) extra.hidden = act.value !== 'move';
    }
    if (all) all.addEventListener('change', function () { $$('[data-row-check]', form).forEach(function (b) { b.checked = all.checked; }); update(); });
    form.addEventListener('change', update);
    // a row button (e.g. "Restore") applies the action to that row only
    $$('[data-row-only]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        $$('[data-row-check]', form).forEach(function (x) { x.checked = false; });
        var own = $('[data-row-check]', b.closest('tr')); if (own) own.checked = true;
      });
    });
    // shift-click range selection
    var last = null;
    $$('[data-row-check]', form).forEach(function (b) {
      b.addEventListener('click', function (e) {
        if (e.shiftKey && last) {
          var boxes = $$('[data-row-check]', form), a = boxes.indexOf(last), z = boxes.indexOf(b);
          boxes.slice(Math.min(a, z), Math.max(a, z) + 1).forEach(function (x) { x.checked = b.checked; });
        }
        last = b;
      });
    });
    update();
  });

  /* selects / checkboxes that submit their filter form right away */
  $$('[data-autosubmit]').forEach(function (el) { el.addEventListener('change', function () { el.form.submit(); }); });

  /* slug preview: fill slug from the name while the slug was not edited by hand */
  $$('[data-slug-from]').forEach(function (slug) {
    var src = $(slug.getAttribute('data-slug-from'));
    if (!src) return;
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = true; });
    src.addEventListener('input', function () {
      if (touched) return;
      slug.value = src.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    });
  });

  /* image drop zone: dropping files fills the file input and submits */
  $$('[data-drop]').forEach(function (zone) {
    var input = $('input[type=file]', zone), form = zone.closest('form');
    ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('is-over'); }); });
    zone.addEventListener('drop', function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length) return;
      input.files = e.dataTransfer.files;
      form.submit();
    });
    if (input && zone.hasAttribute('data-drop-auto')) input.addEventListener('change', function () { if (input.files.length) form.submit(); });
  });

  /* ================= product editor ================= */
  var pf = document.getElementById('pf');
  if (pf && pf.hasAttribute('data-product-form')) {
    var bar = $('[data-savebar]'), dirty = false;
    var inForm = function (el) { return el && el.form === pf; };
    var setDirty = function () { if (!dirty) { dirty = true; if (bar) bar.hidden = false; } };
    document.addEventListener('input', function (e) { if (inForm(e.target) || e.target.closest('[data-rte-area]')) setDirty(); });
    document.addEventListener('change', function (e) { if (inForm(e.target)) setDirty(); });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    var disc = $('[data-discard]');
    if (disc) disc.addEventListener('click', function () { dirty = false; location.reload(); });
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); syncRte(); pf.requestSubmit ? pf.requestSubmit() : pf.submit(); }
    });

    /* rich text editor */
    var rte = $('[data-rte]'), area = rte && $('[data-rte-area]', rte), src = rte && $('[data-rte-source]', rte), htmlBtn = rte && $('[data-rte-html]', rte);
    var htmlMode = false;
    function syncRte() { if (area && src && !htmlMode) src.value = area.innerHTML.trim() === '<br>' ? '' : area.innerHTML; }
    if (rte) {
      try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (err) {}
      $$('[data-cmd]', rte).forEach(function (b) {
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });      // keep the selection in the text
        b.addEventListener('click', function () {
          if (htmlMode) return;
          var cmd = b.getAttribute('data-cmd'), arg = b.getAttribute('data-arg');
          if (cmd === 'createLink') {
            arg = window.prompt('Link address (https://…)', 'https://');
            if (!arg || arg === 'https://') return;
          }
          area.focus();
          document.execCommand(cmd, false, cmd === 'formatBlock' ? '<' + arg + '>' : arg);
          syncRte(); setDirty();
        });
      });
      area.addEventListener('input', syncRte);
      area.addEventListener('paste', function (e) {        // paste as plain text (no foreign styles)
        if (!e.clipboardData) return;
        e.preventDefault();
        document.execCommand('insertText', false, e.clipboardData.getData('text/plain'));
      });
      if (htmlBtn) htmlBtn.addEventListener('click', function () {
        htmlMode = !htmlMode;
        if (htmlMode) { syncRte(); src.hidden = false; area.hidden = true; src.focus(); }
        else { area.innerHTML = src.value; src.hidden = true; area.hidden = false; }
        htmlBtn.setAttribute('aria-pressed', htmlMode ? 'true' : 'false');
      });
      if (src) src.addEventListener('input', setDirty);
      pf.addEventListener('submit', function () { syncRte(); dirty = false; });
    }
    pf.addEventListener('submit', function () { dirty = false; });

    /* variants: add / remove rows */
    var rows = $('[data-variant-rows]'), tpl = $('[data-variant-template]'), countEl = $('[data-variant-count]');
    var newIndex = $$('[data-variant-row]', rows).length + 1;
    function updateCount() {
      var n = $$('[data-variant-row]', rows).filter(function (r) { return !r.classList.contains('is-removed'); }).length;
      if (countEl) countEl.textContent = '(' + n + ')';
    }
    $$('[data-add-variant]').forEach(function (b) {
      b.addEventListener('click', function () {
        var html = tpl.innerHTML.replace(/__KEY__/g, 'new_' + (newIndex++));
        rows.insertAdjacentHTML('beforeend', html);
        var row = rows.lastElementChild;
        applyKarats(row);
        var first = $('input[type=text]', row); if (first) first.focus();
        updateCount(); setDirty();
      });
    });
    rows.addEventListener('click', function (e) {
      var d = e.target.closest('[data-drop-row]');
      if (d) { d.closest('tr').remove(); updateCount(); setDirty(); }
    });
    rows.addEventListener('change', function (e) {
      if (e.target.matches('[data-remove-toggle]')) { e.target.closest('tr').classList.toggle('is-removed', e.target.checked); updateCount(); }
      if (e.target.matches('.pe-switch input')) e.target.closest('tr').classList.toggle('is-off', !e.target.checked);
    });

    /* manual price inputs: shown on demand (the summary column shows the current price range) */
    var vt = $('[data-variant-table]');
    $$('[data-toggle-prices]').forEach(function (b) {
      b.addEventListener('click', function () {
        var on = !vt.classList.contains('show-prices');
        vt.classList.toggle('show-prices', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
    });

    /* option name shown live in the table header */
    var opt = $('[data-optname]');
    if (opt) opt.addEventListener('input', function () {
      var t = opt.value.trim() || 'Style type / length';
      $$('[data-optname-head], [data-optname-label]').forEach(function (el) { el.textContent = t; });
    });

    /* karats not offered: dim their weight / price columns */
    function applyKarats(scope) {
      $$('[data-karat-toggle]').forEach(function (cb) {
        var n = cb.value.slice(0, 2);
        $$('input[name$="[mp' + n + ']"], input[name$="[price' + n + ']"]', scope || rows).forEach(function (i) { i.classList.toggle('is-dim', !cb.checked); });
      });
    }
    $$('[data-karat-toggle]').forEach(function (cb) { cb.addEventListener('change', function () { applyKarats(); }); });

    /* media: show the images of one variant at a time */
    var sw = $('[data-media-switch]');
    if (sw) {
      var showPanel = function (id) {
        $$('[data-media-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-media-panel') !== id; });
      };
      var want = new URLSearchParams(location.search).get('variant');
      if (want && $('[data-media-panel="' + want + '"]')) sw.value = want;
      showPanel(sw.value);
      sw.addEventListener('change', function () { showPanel(sw.value); });
    }

    /* search engine preview + character counters */
    var serpT = $('[data-serp-title]'), serpD = $('[data-serp-desc]'), site = serpT ? serpT.textContent.split(' | ').pop() : '';
    function serp() {
      var t = ($('[data-seo-src="seo_title"]') || {}).value || ($('[data-seo-src="title"]') || {}).value || 'Product title';
      var d = ($('[data-seo-src="seo_description"]') || {}).value || 'Automatic: title, carat, metals and the "from" price.';
      if (serpT) serpT.textContent = t + ' | ' + site;
      if (serpD) serpD.textContent = d;
      $$('[data-count]').forEach(function (i) {
        var c = $('[data-count-for="' + i.name + '"]'); if (!c) return;
        var max = +i.getAttribute('data-count'); c.textContent = i.value.length + ' / ' + max;
        c.classList.toggle('is-over', i.value.length > max);
      });
    }
    $$('[data-seo-src]').forEach(function (i) { i.addEventListener('input', serp); });
    serp();
  }

  /* ================= media library ================= */
  // copy an image address
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var inp = b.parentNode.querySelector('[data-copy-src]'); if (!inp) return;
      inp.select();
      var done = function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(inp.value).then(done, function () { document.execCommand('copy'); done(); });
      else { document.execCommand('copy'); done(); }
    });
  });
  // bulk "attach to style numbers" needs a text field
  $$('[data-media-action]').forEach(function (s) {
    var f = s.form.querySelector('[data-media-styles]');
    s.addEventListener('change', function () { if (f) { f.hidden = s.value !== 'attach'; if (!f.hidden) f.focus(); } });
  });
  // show how many files were chosen for upload
  $$('[data-media-files]').forEach(function (i) {
    var out = i.closest('form').querySelector('[data-media-chosen]');
    i.addEventListener('change', function () { if (out) out.textContent = i.files.length ? i.files.length + ' file(s) selected – click Upload' : ''; });
  });

  // "Choose from library" dialog
  var picker = null;
  function buildPicker() {
    var box = document.createElement('div');
    box.className = 'mp'; box.hidden = true;
    box.innerHTML = '<div class="mp__box" role="dialog" aria-modal="true" aria-labelledby="mpTitle">' +
      '<div class="mp__head"><h2 id="mpTitle">Media library</h2><button type="button" class="adm-btn adm-btn--sm adm-btn--ghost" data-mp-close aria-label="Close">✕</button></div>' +
      '<div class="mp__bar"><label class="adm-search"><input class="adm-input" type="search" placeholder="Search file name, alt text or style number" data-mp-q aria-label="Search"></label>' +
      '<select class="adm-input" data-mp-usage aria-label="Usage"><option value="">All images</option><option value="unused">Not used</option><option value="used">Used</option></select></div>' +
      '<div class="mp__grid" data-mp-grid></div>' +
      '<div class="mp__more"><button type="button" class="adm-btn adm-btn--sm" data-mp-more hidden>Load more</button></div>' +
      '<div class="mp__foot"><span class="muted" data-mp-info></span><a class="adm-btn adm-btn--sm adm-btn--ghost" href="' + window.ADMIN.base + '/admin/media" target="_blank" rel="noopener">Open library / upload ↗</a>' +
      '<button type="button" class="adm-btn adm-btn--sm" data-mp-close>Cancel</button><button type="button" class="adm-btn adm-btn--sm adm-btn--primary" data-mp-ok disabled>Add selected</button></div>' +
      '</div>';
    document.body.appendChild(box);
    var st = { page: 1, pages: 1, sel: {}, multiple: true, btn: null, timer: null };
    var grid = $('[data-mp-grid]', box), q = $('[data-mp-q]', box), usage = $('[data-mp-usage]', box), more = $('[data-mp-more]', box),
        ok = $('[data-mp-ok]', box), info = $('[data-mp-info]', box);
    function count() { var n = Object.keys(st.sel).length; ok.disabled = !n; ok.textContent = st.multiple ? 'Add selected' + (n ? ' (' + n + ')' : '') : 'Use this image'; }
    function load(reset) {
      if (reset) { st.page = 1; grid.innerHTML = ''; }
      var params = new URLSearchParams({ q: q.value.trim(), usage: usage.value, page: st.page });
      fetch(window.ADMIN.base + '/admin/media/picker?' + params, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        st.pages = d.pages;
        info.textContent = d.total + ' image' + (d.total === 1 ? '' : 's');
        d.items.forEach(function (it) {
          var b = document.createElement('button');
          b.type = 'button'; b.className = 'mp-tile' + (st.sel[it.id] ? ' is-sel' : ''); b.setAttribute('aria-pressed', st.sel[it.id] ? 'true' : 'false');
          b.innerHTML = '<img alt="" loading="lazy" width="160" height="160"><span class="mp-tile__cap"></span>';
          b.firstChild.src = it.thumb;
          b.lastChild.textContent = (it.style || it.name || ('#' + it.id)) + (it.uses ? '' : ' · unused');
          b.title = (it.name || '') + (it.uses ? ' · used ' + it.uses + '×' : ' · not used');
          b.addEventListener('click', function () {
            if (!st.multiple) { st.sel = {}; $$('.mp-tile', grid).forEach(function (t) { t.classList.remove('is-sel'); t.setAttribute('aria-pressed', 'false'); }); }
            if (st.sel[it.id]) delete st.sel[it.id]; else st.sel[it.id] = it;
            b.classList.toggle('is-sel', !!st.sel[it.id]); b.setAttribute('aria-pressed', st.sel[it.id] ? 'true' : 'false');
            count();
          });
          b.addEventListener('dblclick', function () { if (!st.multiple) { st.sel = {}; st.sel[it.id] = it; ok.click(); } });
          grid.appendChild(b);
        });
        more.hidden = st.page >= st.pages;
        if (!grid.children.length) grid.innerHTML = '<p class="adm-empty">No images found.</p>';
      });
    }
    q.addEventListener('input', function () { clearTimeout(st.timer); st.timer = setTimeout(function () { load(true); }, 300); });
    usage.addEventListener('change', function () { load(true); });
    more.addEventListener('click', function () { st.page++; load(false); });
    function close() { box.hidden = true; document.body.style.overflow = ''; if (st.btn) st.btn.focus(); }
    $$('[data-mp-close]', box).forEach(function (b) { b.addEventListener('click', close); });
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    box.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    ok.addEventListener('click', function () {
      var items = Object.keys(st.sel).map(function (k) { return st.sel[k]; });
      if (!items.length) return;
      var btn = st.btn;
      if (btn.hasAttribute('data-action')) {                      // attach to a style number (page reloads)
        var form = document.createElement('form');
        form.method = 'post'; form.action = btn.getAttribute('data-action');
        var add = function (n, v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = n; i.value = v; form.appendChild(i); };
        add('_csrf', window.ADMIN.csrf); add('return', btn.getAttribute('data-return') || '');
        items.forEach(function (it) { add('image_ids[]', it.id); });
        document.body.appendChild(form);
        window.onbeforeunload = null;
        form.submit();
      } else {                                                    // fill a single image field
        var inp = $(btn.getAttribute('data-target')), prev = $(btn.getAttribute('data-preview'));
        if (inp) { inp.value = items[0].id; inp.dispatchEvent(new Event('input', { bubbles: true })); }
        if (prev) { prev.src = items[0].medium; prev.hidden = false; }
        var empty = $('[data-picker-empty]'); if (empty) empty.hidden = true;
        close();
      }
    });
    return {
      open: function (btn) {
        st.btn = btn; st.sel = {}; st.multiple = btn.hasAttribute('data-multiple');
        $('#mpTitle', box).textContent = btn.getAttribute('data-title') || 'Media library';
        box.hidden = false; document.body.style.overflow = 'hidden'; count(); load(true); q.focus();
      }
    };
  }
  $$('[data-media-picker]').forEach(function (b) {
    b.addEventListener('click', function () { picker = picker || buildPicker(); picker.open(b); });
  });

  /* warn before leaving a changed form */
  $$('form[data-dirty-check]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });
})();

/* Admin → Pricing: show the fields of the chosen gold price source */
(function () {
  var radios = document.querySelectorAll('[data-gold-source]');
  if (!radios.length) return;
  function sync() {
    var cur = document.querySelector('[data-gold-source]:checked');
    var v = cur ? cur.value : 'free';
    document.querySelectorAll('[data-gold-for]').forEach(function (el) { el.hidden = el.getAttribute('data-gold-for') !== v; });
  }
  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();
})();
