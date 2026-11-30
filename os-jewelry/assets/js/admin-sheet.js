/* Spreadsheet editor for products (Admin → Products → Spreadsheet). No dependencies.
   - every style number is a row, the columns follow the catalogue database
   - ↑ ↓ / Enter move between rows, Tab moves right, Esc restores the cell, Ctrl+S saves
   - pasting a block (from Excel or the database CSV) fills several cells / rows; with a header row the columns
     are matched by name and rows by STYLE NO (unknown style numbers become new rows)
   - only changed rows are sent; each row is saved on its own and errors are shown on the row */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var dataEl = document.getElementById('sheetData');
  if (!dataEl) return;
  var D = JSON.parse(dataEl.textContent);
  var table = $('[data-sheet]'), thead = $('thead', table), tbody = $('tbody', table);

  var COLS = [
    { k: 'style_no', label: 'STYLE NO', w: 112, upper: true, mono: true, sticky: true },
    { k: 'collection', label: 'COLLECTION', w: 210, upper: true, list: 'dl-collection' },
    { k: 'product_group', label: 'PRODUCT GROUP', w: 230, upper: true, list: 'dl-product_group', mono: true },
    { k: 'jewellery_type', label: 'JEWELLERY TYPE', w: 112, upper: true, list: 'dl-jewellery_type' },
    { k: 'setting', label: 'SETTING', w: 104, upper: true, list: 'dl-setting' },
    { k: 'stone', label: 'STONE', w: 100, upper: true, list: 'dl-stone' },
    { k: 'side_stone', label: 'SIDE STONE', w: 100, upper: true, list: 'dl-stone' },
    { k: 'x_type', label: 'X TYPE', w: 110, upper: true, list: 'dl-x_type' },
    { k: 'x_type_name', label: 'X TYPE NAME', w: 112, list: 'dl-x_type_name' },
    { k: 'carats', label: 'CARATS', w: 70, num: true },
    { k: 'total_carat', label: 'TOTAL CARAT', w: 82, num: true },
    { k: 'mp10', label: 'MP-10', w: 66, num: true },
    { k: 'mp14', label: 'MP-14', w: 66, num: true },
    { k: 'mp18', label: 'MP-18', w: 66, num: true },
    { k: 'title', label: 'PRODUCT TITLE', w: 180 },
    { k: 'video_url', label: 'VIDEO URL', w: 180 },
    { k: 'is_visible', label: 'VISIBLE', w: 64, check: true },
    { k: 'price10', label: 'PRICE 10K', w: 82, num: true, hint: 'Manual price (EUR). Empty = formula' },
    { k: 'price14', label: 'PRICE 14K', w: 82, num: true, hint: 'Manual price (EUR). Empty = formula' },
    { k: 'price18', label: 'PRICE 18K', w: 82, num: true, hint: 'Manual price (EUR). Empty = formula' }
  ];
  var KEYS = COLS.map(function (c) { return c.k; });
  // header names accepted when pasting (database CSV / export layout)
  var ALIASES = { 'STYLE NO': 'style_no', 'COLLECTION': 'collection', 'PRODUCT GROUP': 'product_group', 'JEWELLERY TYPE': 'jewellery_type',
    'SETTING': 'setting', 'STONE': 'stone', 'SIDE STONE': 'side_stone', 'X TYPE': 'x_type', 'X TYPE NAME': 'x_type_name', 'CARATS': 'carats',
    'TOTAL CARAT': 'total_carat', 'MP-10': 'mp10', 'MP-14': 'mp14', 'MP-18': 'mp18', 'PRODUCT TITLE': 'title', 'VIDEO URL': 'video_url',
    'VISIBLE': 'is_visible', 'PRICE 10K': 'price10', 'PRICE 14K': 'price14', 'PRICE 18K': 'price18' };

  var rows = [], seq = 0;
  var btnSave = $('[data-sheet-save]'), btnDiscard = $('[data-sheet-discard]'), btnTrash = $('[data-sheet-trash]'), statusEl = $('[data-sheet-status]');

  /* ---------- header ---------- */
  var hr = document.createElement('tr');
  hr.innerHTML = '<th class="sheet-sel"><input type="checkbox" data-sel-all aria-label="Select all rows"></th>' +
    COLS.map(function (c) { return '<th style="min-width:' + c.w + 'px"' + (c.sticky ? ' class="sheet-sticky"' : '') + (c.hint ? ' title="' + c.hint + '"' : '') + '>' + c.label + '</th>'; }).join('') +
    '<th>IMAGES</th><th></th><th class="sheet-status-col">STATUS</th>';
  thead.appendChild(hr);

  /* ---------- rows ---------- */
  function norm(c, v) {
    if (c.check) return v ? 1 : 0;
    v = v == null ? '' : String(v).trim();
    return c.upper ? v.toUpperCase().replace(/\s+/g, ' ') : v;
  }
  function makeRow(data, isNew, before) {
    var r = { key: 'k' + (++seq), id: isNew ? null : data.id, design: data.design_id || null, images: data.images || 0, orig: {}, cur: {}, isNew: isNew, cells: {} };
    COLS.forEach(function (c) { var v = norm(c, data[c.k]); r.cur[c.k] = v; r.orig[c.k] = isNew ? (c.check ? 1 : '') : v; });
    if (isNew && data.is_visible === undefined) { r.cur.is_visible = 1; r.orig.is_visible = 1; }
    var tr = document.createElement('tr');
    tr.className = isNew ? 'is-new' : '';
    var td = document.createElement('td'); td.className = 'sheet-sel';
    var sel = document.createElement('input'); sel.type = 'checkbox'; sel.setAttribute('aria-label', 'Select row'); sel.setAttribute('data-sel', '');
    td.appendChild(sel); tr.appendChild(td);
    COLS.forEach(function (c) {
      var cell = document.createElement('td');
      if (c.sticky) cell.className = 'sheet-sticky';
      var inp = document.createElement('input');
      if (c.check) { inp.type = 'checkbox'; inp.checked = !!r.cur[c.k]; cell.className += ' sheet-check'; }
      else {
        inp.type = 'text'; inp.value = r.cur[c.k]; inp.spellcheck = false; inp.autocomplete = 'off';
        if (c.list) inp.setAttribute('list', c.list);
        if (c.num) { inp.inputMode = 'decimal'; inp.className = 'is-num'; }
        if (c.upper) inp.className += ' is-upper';
        if (c.mono) inp.className += ' is-mono';
      }
      inp.setAttribute('data-col', c.k);
      inp.setAttribute('aria-label', c.label);
      cell.appendChild(inp); tr.appendChild(cell);
      r.cells[c.k] = inp;
    });
    var img = document.createElement('td'); img.className = 'sheet-ro';
    img.innerHTML = r.id ? '<a href="' + D.styleUrl + r.id + '#images" title="Images of this style">' + r.images + '</a>' : '—';
    tr.appendChild(img);
    var act = document.createElement('td'); act.className = 'sheet-act';
    act.innerHTML = '<button type="button" data-dup title="Duplicate row (new style number)" aria-label="Duplicate row">⧉</button>' +
      (r.id ? '<a href="' + D.editUrl + r.design + '" title="Open the product editor" aria-label="Open product">↗</a>' : '<button type="button" data-drop title="Remove this new row" aria-label="Remove new row">×</button>');
    tr.appendChild(act);
    var st = document.createElement('td'); st.className = 'sheet-status-col'; tr.appendChild(st);
    r.tr = tr; r.statusCell = st; r.sel = sel;
    tr._row = r;
    if (before) tbody.insertBefore(tr, before); else tbody.appendChild(tr);
    rows.splice(before ? rows.indexOf(before._row) : rows.length, 0, r);
    paint(r);
    return r;
  }

  function isDirty(r) {
    if (r.isNew) return KEYS.some(function (k) { return k !== 'is_visible' && r.cur[k] !== ''; });
    return KEYS.some(function (k) { return String(r.cur[k]) !== String(r.orig[k]); });
  }
  function paint(r) {
    COLS.forEach(function (c) { r.cells[c.k].parentNode.classList.toggle('is-dirty', !r.isNew && String(r.cur[c.k]) !== String(r.orig[c.k])); });
    r.tr.classList.toggle('is-changed', isDirty(r));
    r.tr.classList.toggle('is-off', !r.cur.is_visible);
    if (!r.error) r.statusCell.textContent = r.isNew ? (isDirty(r) ? 'new' : '') : (isDirty(r) ? 'changed' : (r.saved || ''));
  }
  function refresh() {
    var dirty = rows.filter(isDirty).length;
    var errs = rows.filter(function (r) { return r.error; }).length;
    statusEl.textContent = dirty ? dirty + ' row' + (dirty === 1 ? '' : 's') + ' changed' + (errs ? ' · ' + errs + ' with errors' : '') : (errs ? errs + ' rows with errors' : 'No changes');
    btnSave.disabled = !dirty;
    btnDiscard.disabled = !dirty;
    btnTrash.disabled = !rows.some(function (r) { return r.sel.checked && r.id; });
  }

  D.rows.forEach(function (d) { makeRow(d, false); });
  if (!D.rows.length) makeRow({}, true);
  refresh();

  /* ---------- editing ---------- */
  tbody.addEventListener('input', function (e) {
    var k = e.target.getAttribute('data-col'); if (!k) return;
    var r = e.target.closest('tr')._row, c = COLS[KEYS.indexOf(k)];
    r.cur[k] = norm(c, c.check ? e.target.checked : e.target.value);
    r.error = null; r.tr.classList.remove('has-error');
    paint(r); refresh();
  });
  tbody.addEventListener('change', function (e) {
    if (e.target.hasAttribute('data-sel')) { refresh(); return; }
    var k = e.target.getAttribute('data-col');
    if (k && COLS[KEYS.indexOf(k)].check) e.target.dispatchEvent(new Event('input', { bubbles: true }));
    if (k && COLS[KEYS.indexOf(k)].upper && e.target.type === 'text') e.target.value = e.target.value.toUpperCase();
  });
  $('[data-sel-all]').addEventListener('change', function (e) { rows.forEach(function (r) { if (r.id) r.sel.checked = e.target.checked; }); refresh(); });

  function cellAt(r, k) { return r && r.cells[k]; }
  function focusCell(inp) { if (!inp) return; inp.focus(); if (inp.select && inp.type === 'text') inp.select(); }

  tbody.addEventListener('keydown', function (e) {
    var k = e.target.getAttribute('data-col'); if (!k) return;
    var r = e.target.closest('tr')._row, i = rows.indexOf(r);
    var atStart = e.target.type !== 'text' || e.target.selectionStart === 0 && e.target.selectionEnd === 0;
    var atEnd = e.target.type !== 'text' || e.target.selectionStart === e.target.value.length;
    if (e.key === 'ArrowDown' || (e.key === 'Enter' && !e.shiftKey)) { e.preventDefault(); if (rows[i + 1]) focusCell(cellAt(rows[i + 1], k)); }
    else if (e.key === 'ArrowUp' || (e.key === 'Enter' && e.shiftKey)) { e.preventDefault(); if (rows[i - 1]) focusCell(cellAt(rows[i - 1], k)); }
    else if (e.key === 'ArrowRight' && atEnd && e.target.type === 'text' && e.target.selectionStart === e.target.selectionEnd) { var n = KEYS[KEYS.indexOf(k) + 1]; if (n) { e.preventDefault(); focusCell(cellAt(r, n)); } }
    else if (e.key === 'ArrowLeft' && atStart) { var p = KEYS[KEYS.indexOf(k) - 1]; if (p) { e.preventDefault(); focusCell(cellAt(r, p)); } }
    else if (e.key === 'Escape') {
      var c = COLS[KEYS.indexOf(k)];
      if (c.check) e.target.checked = !!r.orig[k]; else e.target.value = r.orig[k];
      r.cur[k] = r.orig[k]; paint(r); refresh();
    }
  });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); }
  });

  /* ---------- paste a block ---------- */
  tbody.addEventListener('paste', function (e) {
    var k = e.target.getAttribute('data-col');
    if (!k || !e.clipboardData) return;
    var text = e.clipboardData.getData('text/plain');
    if (!/[\t\n]/.test(text.replace(/\r?\n$/, ''))) return;           // single value: normal paste
    e.preventDefault();
    var lines = text.replace(/\r/g, '').replace(/\n+$/, '').split('\n');
    var delim = lines[0].indexOf('\t') !== -1 ? '\t' : (lines[0].indexOf(';') !== -1 ? ';' : ',');
    var grid = lines.map(function (l) { return splitLine(l, delim); });
    var head = grid[0].map(function (h) { return h.trim().toUpperCase(); });
    var byHeader = head.indexOf('STYLE NO') !== -1;
    var touched = 0, added = 0;
    if (byHeader) {
      var map = head.map(function (h) { return ALIASES[h === 'IMAGE 1' ? '' : h] || null; });
      grid.slice(1).forEach(function (vals) {
        var styleIdx = head.indexOf('STYLE NO'), style = (vals[styleIdx] || '').trim().toUpperCase();
        if (!style) return;
        var r = rows.filter(function (x) { return x.cur.style_no === style; })[0];
        // not on this page: new row that updates the existing style number when it exists (like an import)
        if (!r) { r = makeRow({}, true); r.upsert = true; added++; }
        map.forEach(function (key, ci) { if (key) setCell(r, key, vals[ci]); });
        touched++;
      });
    } else {
      var start = rows.indexOf(e.target.closest('tr')._row), c0 = KEYS.indexOf(k);
      grid.forEach(function (vals, ri) {
        var r = rows[start + ri];
        if (!r) { r = makeRow({}, true); added++; }
        vals.forEach(function (v, ci) { var key = KEYS[c0 + ci]; if (key) setCell(r, key, v); });
        touched++;
      });
    }
    refresh();
    toast('Pasted ' + touched + ' row' + (touched === 1 ? '' : 's') + (added ? ' (' + added + ' new)' : '') + (byHeader ? ', columns matched by name' : ''));
  });
  function splitLine(line, delim) {
    if (delim === '\t') return line.split('\t');
    var out = [], cur = '', q = false;                                   // simple CSV with quotes
    for (var i = 0; i < line.length; i++) {
      var ch = line[i];
      if (q) { if (ch === '"' && line[i + 1] === '"') { cur += '"'; i++; } else if (ch === '"') q = false; else cur += ch; }
      else if (ch === '"') q = true; else if (ch === delim) { out.push(cur); cur = ''; } else cur += ch;
    }
    out.push(cur); return out;
  }
  function setCell(r, k, v) {
    var c = COLS[KEYS.indexOf(k)]; if (!c) return;
    if (c.check) { var on = /^(1|y|yes|true|x|visible|ja)$/i.test(String(v).trim()); r.cells[k].checked = on; r.cur[k] = on ? 1 : 0; }
    else { r.cur[k] = norm(c, v); r.cells[k].value = r.cur[k]; }
    r.error = null; r.tr.classList.remove('has-error'); paint(r);
  }

  /* ---------- add / duplicate / drop rows ---------- */
  $('[data-sheet-add]').addEventListener('click', function () {
    var r = makeRow({}, true);
    r.tr.scrollIntoView({ block: 'center' });
    focusCell(r.cells.style_no); refresh();
  });
  tbody.addEventListener('click', function (e) {
    var tr = e.target.closest('tr'); if (!tr) return;
    if (e.target.closest('[data-dup]')) {
      var src = tr._row, data = {};
      KEYS.forEach(function (k) { data[k] = src.cur[k]; });
      data.style_no = '';
      var next = tr.nextElementSibling;
      var r = makeRow(data, true, next);
      KEYS.forEach(function (k) { if (k !== 'style_no') r.orig[k] = ''; });
      paint(r); focusCell(r.cells.style_no); refresh();
    }
    if (e.target.closest('[data-drop]')) {
      rows.splice(rows.indexOf(tr._row), 1); tr.remove(); refresh();
    }
  });

  /* ---------- save / trash ---------- */
  function send(payload) {
    return fetch(D.saveUrl, { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.ADMIN.csrf, 'X-Requested-With': 'fetch' },
      body: JSON.stringify(payload) }).then(function (r) { return r.json().then(function (d) { if (!r.ok) throw new Error(d.error || 'Saving failed'); return d; }); });
  }
  function save() {
    var dirty = rows.filter(isDirty);
    if (!dirty.length) return;
    btnSave.disabled = true; btnSave.lastChild.textContent = ' Saving…';
    var payload = { rows: dirty.map(function (r) { var o = { key: r.key, id: r.id, upsert: !!r.upsert }; KEYS.forEach(function (k) { o[k] = r.cur[k]; }); return o; }) };
    send(payload).then(function (d) {
      var byKey = {};
      d.results.forEach(function (x) { byKey[x.key] = x; });
      dirty.forEach(function (r) {
        var x = byKey[r.key]; if (!x) return;
        if (x.ok) {
          r.error = null; r.tr.classList.remove('has-error', 'is-new');
          if (r.isNew) { r.isNew = false; r.id = x.id; r.design = x.design_id; r.tr.querySelector('.sheet-act').innerHTML = '<button type="button" data-dup title="Duplicate row" aria-label="Duplicate row">⧉</button><a href="' + D.editUrl + x.design_id + '" title="Open the product editor" aria-label="Open product">↗</a>'; r.tr.querySelector('.sheet-ro').innerHTML = '<a href="' + D.styleUrl + x.id + '#images">0</a>'; }
          KEYS.forEach(function (k) { r.orig[k] = r.cur[k]; });
          if (x.style_no) { r.cur.style_no = r.orig.style_no = x.style_no; r.cells.style_no.value = x.style_no; }
          r.saved = x.created ? '✓ created' : '✓ saved';
          r.statusCell.className = 'sheet-status-col is-ok';
        } else {
          r.error = x.errors.join(' · ');
          r.tr.classList.add('has-error');
          r.statusCell.className = 'sheet-status-col is-err';
          r.statusCell.textContent = r.error; r.statusCell.title = r.error;
        }
        paint(r);
      });
      var s = d.stats;
      toast('Saved: ' + s.created + ' new, ' + s.updated + ' updated' + (s.unchanged ? ', ' + s.unchanged + ' unchanged' : '') + (s.errors ? ' · ' + s.errors + ' row(s) with errors – see STATUS' : ''), s.errors);
      var firstErr = rows.filter(function (r) { return r.error; })[0];
      if (firstErr) firstErr.tr.scrollIntoView({ block: 'center' });
    }).catch(function (err) { toast(err.message, true); })
      .then(function () { btnSave.lastChild.textContent = ' Save changes'; refresh(); });
  }
  btnSave.addEventListener('click', save);
  btnDiscard.addEventListener('click', function () { if (window.confirm('Discard all unsaved changes?')) { leaving = true; location.reload(); } });
  btnTrash.addEventListener('click', function () {
    var sel = rows.filter(function (r) { return r.sel.checked && r.id; });
    if (!sel.length || !window.confirm('Move ' + sel.length + ' style number(s) to the trash? You can restore them from the Trash.')) return;
    send({ rows: [], trash: sel.map(function (r) { return r.id; }) }).then(function (d) {
      sel.forEach(function (r) { rows.splice(rows.indexOf(r), 1); r.tr.remove(); });
      toast(d.stats.trashed + ' style number(s) moved to the trash.'); refresh();
    }).catch(function (err) { toast(err.message, true); });
  });
  var leaving = false;
  window.addEventListener('beforeunload', function (e) { if (!leaving && rows.some(isDirty)) { e.preventDefault(); e.returnValue = ''; } });

  /* ---------- small toast ---------- */
  var tEl = document.createElement('div'); tEl.className = 'sheet-toast'; tEl.setAttribute('role', 'status'); document.body.appendChild(tEl);
  var tT;
  function toast(msg, bad) {
    tEl.textContent = msg; tEl.classList.toggle('is-bad', !!bad); tEl.classList.add('is-on');
    clearTimeout(tT); tT = setTimeout(function () { tEl.classList.remove('is-on'); }, bad ? 7000 : 3500);
  }
})();
