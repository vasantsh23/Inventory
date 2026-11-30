/**
 * 360° image-sequence viewer (same idea as the reference theme's Product360Viewer):
 * frames are drawn on a canvas; dragging scrubs through them. Neighbouring frames are
 * cross-faded so even a short sequence (12 frames) rotates smoothly.
 *
 * Markup: <div class="viewer360" data-viewer360='{"default":[...urls], "white-gold":[...]}'>
 *           <canvas class="viewer360__canvas"></canvas> … loader / hint / play button
 *         </div>
 * Listens to the document event "variant:changed" ({detail:{variant:{colour:"White Gold"}}})
 * to switch to a colour-specific frame set when one exists.
 */
(function () {
  'use strict';

  function Viewer(root) {
    this.root = root;
    this.sets = JSON.parse(root.getAttribute('data-viewer360'));
    this.canvas = root.querySelector('.viewer360__canvas');
    this.ctx = this.canvas.getContext('2d');
    this.loader = root.querySelector('.viewer360__loader');
    this.pct = root.querySelector('.viewer360__pct');
    this.bar = root.querySelector('.viewer360__bar i');
    this.hint = root.querySelector('.viewer360__hint');
    this.playBtn = root.querySelector('.viewer360__play');
    this.slide = root.closest('.slide');
    this.cache = {};          // setKey -> [Image]
    this.frames = [];
    this.setKey = null;
    this.pos = 0;             // fractional frame position
    this.vel = 0;             // frames per ms (inertia)
    this.auto = true;         // auto-spin until the user interacts
    this.dragging = false;
    this.lastT = 0;
    this.started = false;
    this.bind();
    this.resize();
    this.useSet(this.pickSet(window.PRODUCT && window.PRODUCT.variants && currentColour()));
  }

  function currentColour() {
    var checked = document.querySelector('.swatch input:checked');
    return checked ? checked.value.replace(/\s*\d+K$/, '') : null;
  }
  function slug(colour) { return colour ? colour.toLowerCase().replace(/\s+/g, '-') : 'default'; }

  Viewer.prototype.pickSet = function (colour) {
    var s = slug(colour);
    return this.sets[s] ? s : 'default';
  };

  Viewer.prototype.useSet = function (key) {
    if (key === this.setKey) return;
    this.setKey = key;
    var self = this, urls = this.sets[key];
    // colour-specific frames are real photos: no CSS tint needed
    this.canvas.toggleAttribute('data-tint', key === 'default');
    if (this.cache[key]) { this.frames = this.cache[key]; this.draw(); return; }
    var imgs = [], done = 0;
    this.loader.classList.remove('is-done');
    this.pct.textContent = '0%'; this.bar.style.width = '0%';
    urls.forEach(function (u, i) {
      var im = new Image();
      im.decoding = 'async';
      im.onload = im.onerror = function () {
        done++;
        var p = Math.round(done / urls.length * 100);
        self.pct.textContent = p + '%'; self.bar.style.width = p + '%';
        if (i === 0 || done === urls.length) self.draw();
        if (done === urls.length) {
          self.loader.classList.add('is-done');
          self.start();
        }
      };
      im.src = u;
      imgs.push(im);
    });
    this.cache[key] = this.frames = imgs;
  };

  Viewer.prototype.resize = function () {
    var r = this.root.getBoundingClientRect(), dpr = Math.min(window.devicePixelRatio || 1, 2);
    if (!r.width) return;
    this.canvas.width = Math.round(r.width * dpr);
    this.canvas.height = Math.round(r.height * dpr);
    this.draw();
  };

  Viewer.prototype.drawFrame = function (img, alpha) {
    if (!img || !img.complete || !img.naturalWidth) return;
    var cw = this.canvas.width, ch = this.canvas.height;
    var s = Math.min(cw / img.naturalWidth, ch / img.naturalHeight) * 0.94;
    var w = img.naturalWidth * s, h = img.naturalHeight * s;
    this.ctx.globalAlpha = alpha;
    this.ctx.drawImage(img, (cw - w) / 2, (ch - h) / 2, w, h);
  };

  Viewer.prototype.draw = function () {
    var n = this.frames.length;
    if (!n) return;
    var p = ((this.pos % n) + n) % n, a = Math.floor(p), b = (a + 1) % n, f = p - a;
    this.ctx.globalAlpha = 1;
    this.ctx.fillStyle = '#fff';
    this.ctx.fillRect(0, 0, this.canvas.width, this.canvas.height);
    this.ctx.imageSmoothingQuality = 'high';
    // frames are 360/n degrees apart: hold each frame, then cross-fade only in the last
    // part of the step (avoids a "double image" look with short sequences)
    var hold = n >= 60 ? 0 : 0.55;
    var blend = Math.max(0, (f - hold) / (1 - hold));
    blend = blend * blend * (3 - 2 * blend);   // smoothstep
    this.drawFrame(this.frames[a], 1);
    if (blend > 0.001) this.drawFrame(this.frames[b], blend);
    this.ctx.globalAlpha = 1;
  };

  /* animation loop: auto-spin + inertia */
  Viewer.prototype.start = function () {
    if (this.started) return;
    this.started = true;
    var self = this;
    function tick(t) {
      var dt = self.lastT ? Math.min(t - self.lastT, 50) : 16;
      self.lastT = t;
      var visible = !self.slide || self.slide.classList.contains('is-active');
      if (visible && !self.dragging) {
        if (Math.abs(self.vel) > 0.00002) {
          self.pos += self.vel * dt;
          self.vel *= Math.pow(0.994, dt);   // friction
          self.draw();
        } else if (self.auto && !document.hidden) {
          self.pos += dt * self.frames.length / 6000;   // one full turn every 6 s
          self.draw();
        }
      }
      requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  };

  Viewer.prototype.stopAuto = function () {
    this.auto = false;
    this.playBtn.classList.add('is-paused');
    this.playBtn.setAttribute('aria-label', 'Play rotation');
  };

  Viewer.prototype.bind = function () {
    var self = this, startX = 0, lastX = 0, lastMoveT = 0;
    var pxPerTurn = function () { return Math.max(360, self.root.clientWidth * 1.4); };

    this.canvas.addEventListener('pointerdown', function (e) {
      if (e.button !== undefined && e.button !== 0) return;
      self.dragging = true; self.vel = 0; self.stopAuto();
      startX = lastX = e.clientX; lastMoveT = performance.now();
      self.canvas.setPointerCapture(e.pointerId);
      self.root.classList.add('is-dragging');
      self.hint.classList.add('is-hidden');
    });
    this.canvas.addEventListener('pointermove', function (e) {
      if (!self.dragging) return;
      var now = performance.now(), dx = e.clientX - lastX;
      var df = -dx / pxPerTurn() * self.frames.length;
      self.pos += df;
      var dt = Math.max(now - lastMoveT, 1);
      self.vel = df / dt;
      lastX = e.clientX; lastMoveT = now;
      self.draw();
    });
    function end(e) {
      if (!self.dragging) return;
      self.dragging = false;
      self.root.classList.remove('is-dragging');
      if (performance.now() - lastMoveT > 80) self.vel = 0;   // released without flick
      try { self.canvas.releasePointerCapture(e.pointerId); } catch (_) {}
    }
    this.canvas.addEventListener('pointerup', end);
    this.canvas.addEventListener('pointercancel', end);

    this.root.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault(); self.stopAuto(); self.vel = 0;
      self.pos = Math.round(self.pos) + (e.key === 'ArrowRight' ? 1 : -1);
      self.draw();
    });

    this.playBtn.addEventListener('click', function () {
      self.auto = !self.auto; self.vel = 0;
      self.playBtn.classList.toggle('is-paused', !self.auto);
      self.playBtn.setAttribute('aria-label', self.auto ? 'Pause rotation' : 'Play rotation');
    });

    window.addEventListener('resize', function () { self.resize(); });
    if (window.ResizeObserver) new ResizeObserver(function () { self.resize(); }).observe(this.root);

    // canvas size is 0 while the slide is hidden on some layouts: redraw when it becomes active
    if (this.slide && window.MutationObserver) {
      new MutationObserver(function () {
        if (self.slide.classList.contains('is-active')) { self.resize(); }
      }).observe(this.slide, { attributes: true, attributeFilter: ['class'] });
    }

    document.addEventListener('variant:changed', function (e) {
      var v = e.detail && e.detail.variant;
      if (v) self.useSet(self.pickSet(v.colour));
    });
  };

  function init() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-viewer360]'), function (el) { el._viewer360 = new Viewer(el); });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
