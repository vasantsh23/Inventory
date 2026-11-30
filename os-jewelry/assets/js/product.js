(function () {
  'use strict';
  var P = window.PRODUCT;
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var byId = {};
  P.variants.forEach(function (v) { byId[v.id] = v; });
  var current = byId[P.selected];

  function money(n) {
    return '€' + n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }
  function toast(msg) {
    var t = $('#toast'); t.textContent = msg; t.classList.add('is-visible');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('is-visible'); }, 2200);
  }

  /* ---------- Variant selection ---------- */
  function selectVariant(id, pushUrl) {
    var v = byId[id]; if (!v) return;
    current = v;
    $('#price').textContent = v.price_formatted;
    $('#stickyPrice').textContent = v.price_formatted;
    $('#selColour').textContent = v.title;
    $('#selGrams').textContent = ' ' + v.grams.toFixed(2) + ' Grams';
    $('#sku').textContent = v.sku;
    $('#stickySelect').value = String(v.id);
    $$('.swatch').forEach(function (s) {
      var input = $('input', s);
      var on = input.getAttribute('data-variant') === String(v.id);
      s.classList.toggle('is-active', on); input.checked = on;
    });
    $$('[data-variant-row]').forEach(function (r) { r.classList.toggle('is-current', r.getAttribute('data-variant-row') === String(v.id)); });
    // keep the chosen colour/karat when switching to another style (More Options)
    $$('[data-more-option]').forEach(function (a) {
      var u = new URL(a.href, location.href); u.searchParams.set('variant', v.id); a.href = u.pathname + u.search;
    });
    document.body.classList.remove('tint-YG', 'tint-WG', 'tint-RG');
    document.body.classList.add('tint-' + v.tint);
    document.dispatchEvent(new CustomEvent('variant:changed', { detail: { variant: v } }));
    if (pushUrl) {
      var url = new URL(location.href); url.searchParams.set('variant', v.id);
      history.replaceState(null, '', url);
    }
  }
  $$('.swatch input').forEach(function (i) {
    i.addEventListener('change', function () { selectVariant(i.getAttribute('data-variant'), true); });
  });
  $('#stickySelect').addEventListener('change', function (e) { selectVariant(e.target.value, true); });
  selectVariant(current.id, false);

  /* ---------- Gallery ---------- */
  function showSlide(i) {
    $$('.thumb').forEach(function (t) { t.classList.toggle('is-active', t.getAttribute('data-index') === String(i)); });
    $$('.slide').forEach(function (s) {
      var on = s.getAttribute('data-index') === String(i);
      s.classList.toggle('is-active', on);
      var vid = $('[data-gif-video]', s);
      if (vid) setGif(vid, on);   // autoplay when shown, stop when leaving
    });
  }

  /* ---------- Video item (animated GIF; "pause" shows the still poster frame) ---------- */
  function setGif(box, play) {
    var img = $('.gif-video__media', box), btn = $('.gif-video__btn', box);
    img.src = play ? img.getAttribute('data-src') : img.getAttribute('data-poster');
    box.classList.toggle('is-playing', play);
    btn.setAttribute('aria-label', play ? 'Pause video' : 'Play video');
  }
  $$('[data-gif-video]').forEach(function (box) {
    box.addEventListener('click', function () { setGif(box, !box.classList.contains('is-playing')); });
  });
  $$('.thumb').forEach(function (t) { t.addEventListener('click', function () { showSlide(t.getAttribute('data-index')); }); });

  /* ---------- Quantity ---------- */
  var qty = $('#qty');
  $$('[data-qty]').forEach(function (b) {
    b.addEventListener('click', function () {
      var n = (parseInt(qty.value, 10) || 1) + parseInt(b.getAttribute('data-qty'), 10);
      qty.value = Math.max(1, Math.min(P.stock, n));
    });
  });

  /* ---------- Cart (localStorage, demo only) ---------- */
  var CART_KEY = 'demo_cart_' + P.style;
  function readCart() { try { return JSON.parse(localStorage.getItem(CART_KEY)) || []; } catch (e) { return []; } }
  function writeCart(c) { try { localStorage.setItem(CART_KEY, JSON.stringify(c)); } catch (e) {} }
  var cart = readCart();
  function renderCart() {
    var box = $('#cartItems'), total = 0, count = 0;
    if (!cart.length) { box.innerHTML = '<p class="cart-empty">Your cart is empty.</p>'; }
    else {
      box.innerHTML = cart.map(function (it, idx) {
        var v = byId[it.id]; total += v.price * it.qty; count += it.qty;
        return '<div class="cart-item"><img src="' + P.image + '" alt=""><div><div class="cart-item__title">' + P.title +
          '</div><small>' + v.title + ' · ' + v.sku + '</small><small>Qty ' + it.qty + '</small><button data-remove="' + idx + '">Remove</button></div><strong>' + money(v.price * it.qty) + '</strong></div>';
      }).join('');
    }
    $('#cartTotal').textContent = money(total);
    $('#cartCount').textContent = count;
    $$('[data-remove]').forEach(function (b) {
      b.addEventListener('click', function () { cart.splice(+b.getAttribute('data-remove'), 1); writeCart(cart); renderCart(); });
    });
  }
  function addToCart(q) {
    var found = cart.filter(function (it) { return it.id === current.id; })[0];
    if (found) found.qty += q; else cart.push({ id: current.id, qty: q });
    writeCart(cart); renderCart(); openDrawer('cart');
  }
  $('#addToCart').addEventListener('click', function () { addToCart(parseInt(qty.value, 10) || 1); });
  $('#stickyAdd').addEventListener('click', function () { addToCart(1); });
  $('#buyNow').addEventListener('click', function () { toast('Demo: would go to checkout with ' + current.title + ' – ' + current.price_formatted); });
  renderCart();

  /* ---------- Wishlist ---------- */
  $('#wishBtn').addEventListener('click', function () {
    var on = this.classList.toggle('is-active');
    $('#wishCount').textContent = on ? 1 : 0;
    toast(on ? 'Added to wishlist' : 'Removed from wishlist');
  });

  /* ---------- Share ---------- */
  $('#shareBtn').addEventListener('click', function (e) {
    e.preventDefault();
    var url = location.href;
    if (navigator.share) { navigator.share({ title: P.title, url: url }).catch(function () {}); return; }
    if (navigator.clipboard) navigator.clipboard.writeText(url).then(function () { toast('Link copied'); }, function () { toast(url); });
    else toast(url);
  });

  /* ---------- Drawers & modals ---------- */
  var overlay = $('#overlay');
  function openDrawer(name) { $('#' + name + 'Drawer').classList.add('is-open'); overlay.classList.add('is-open'); }
  function closeAll() {
    $$('.drawer.is-open, .modal.is-open').forEach(function (d) { d.classList.remove('is-open'); });
    overlay.classList.remove('is-open');
  }
  $$('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); openDrawer(b.getAttribute('data-drawer-open')); }); });
  $$('[data-modal-open]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); $('#modal-' + b.getAttribute('data-modal-open')).classList.add('is-open'); });
  });
  $$('[data-close]').forEach(function (b) { b.addEventListener('click', closeAll); });
  overlay.addEventListener('click', closeAll);
  $$('.modal').forEach(function (m) { m.addEventListener('click', function (e) { if (e.target === m) closeAll(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

  /* ---------- Sticky add-to-cart bar ---------- */
  var mainBtn = $('#addToCart'), sticky = $('#stickyAtc');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (entries) {
      var e = entries[0];
      sticky.classList.toggle('is-visible', !e.isIntersecting && e.boundingClientRect.top < 0);
    }).observe(mainBtn);
  }

  /* ---------- Live viewers (gentle random drift, demo) ---------- */
  var viewing = $('#viewing');
  setInterval(function () {
    var n = parseInt(viewing.textContent, 10) + (Math.random() < 0.5 ? -1 : 1);
    viewing.textContent = Math.max(8, Math.min(32, n));
  }, 6000);
})();
