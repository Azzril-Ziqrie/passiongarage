/** Halaman depan: pop-up pembayaran, pop-up mata uang. Butuh site.js. */
(function () {
  'use strict';

  var $ = function (id) { return document.getElementById(id); };
  function on(id, event, handler) { var el = $(id); if (el) el.addEventListener(event, handler); return el; }

  /* ── hero: pengguna yang meminta gerak dikurangi melihat poster diam, bukan video berputar ── */
  (function () {
    var video = document.querySelector('.hero video');
    if (!video || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    video.removeAttribute('autoplay');
    video.pause();
  })();

  /* ── video dari admin: tanpa autoplay untuk yang meminta gerak dikurangi, tapi tetap bisa diputar ── */
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.querySelectorAll('.media video, .journal video, .community video').forEach(function (video) {
      video.removeAttribute('autoplay');
      video.pause();
      video.controls = true;
    });
  }

  /* ── baris geser (Journal, Community): seret dengan mouse, lepas dengan momentum ──
     Sentuhan memakai scroll bawaan browser. Untuk mouse: isi menempel 1:1 pada pointer (pointer capture), kecepatan
     dilepas dari beberapa titik terakhir lalu diteruskan sebagai peluruhan eksponensial — jaraknya = kecepatan × tau,
     sama seperti proyeksi momentum scroll. Klik yang menutup sebuah seretan dibatalkan supaya tidak membuka link. */
  var DRAG_TAU_MS = 500, DRAG_THRESHOLD = 4, DRAG_SAMPLE_WINDOW_MS = 100;
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function releaseVelocity(samples) {
    var first = samples[0], last = samples[samples.length - 1];
    var dt = last.t - first.t;
    return dt > 0 ? (first.x - last.x) / dt : 0;   // px/ms; positif = menggeser isi ke kanan
  }

  function enableDragScroll(strip) {
    var drag = null, frame = 0, dragged = false;

    function markScrollable() { strip.classList.toggle('is-scrollable', strip.scrollWidth > strip.clientWidth + 1); }
    markScrollable();
    window.addEventListener('resize', markScrollable);
    window.addEventListener('load', markScrollable);

    function glide(velocity) {
      var start = strip.scrollLeft, begin = performance.now();
      var distance = velocity * DRAG_TAU_MS;
      (function step(now) {
        var t = now - begin;
        strip.scrollLeft = start + distance * (1 - Math.exp(-t / DRAG_TAU_MS));
        if (t < DRAG_TAU_MS * 6 && Math.abs(distance * Math.exp(-t / DRAG_TAU_MS)) > 0.5) {
          frame = requestAnimationFrame(step);
        } else {
          strip.classList.remove('is-dragging');   // snap kembali aktif
        }
      })(begin);
    }

    strip.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      cancelAnimationFrame(frame);
      drag = { x: e.clientX, left: strip.scrollLeft, samples: [{ x: e.clientX, t: e.timeStamp }] };
      dragged = false;
    });

    strip.addEventListener('pointermove', function (e) {
      if (!drag) return;
      if (!(e.buttons & 1)) { endDrag(); return; }   // tombol dilepas di luar strip
      var dx = e.clientX - drag.x;
      if (!dragged && Math.abs(dx) < DRAG_THRESHOLD) return;
      // capture baru setelah benar-benar menggeser: kalau sejak pointerdown, klik jatuh ke strip dan link kartu tidak terbuka
      if (!dragged) strip.setPointerCapture(e.pointerId);
      dragged = true;
      strip.classList.add('is-dragging');
      strip.scrollLeft = drag.left - dx;
      drag.samples.push({ x: e.clientX, t: e.timeStamp });
      while (drag.samples.length > 2 && e.timeStamp - drag.samples[0].t > DRAG_SAMPLE_WINDOW_MS) drag.samples.shift();
    });

    function endDrag() {
      if (!drag) return;
      var velocity = releaseVelocity(drag.samples);
      drag = null;
      if (!dragged) return;
      if (reduceMotion || Math.abs(velocity) < 0.05) { strip.classList.remove('is-dragging'); return; }
      glide(velocity);
    }
    strip.addEventListener('pointerup', endDrag);
    strip.addEventListener('pointercancel', endDrag);

    strip.addEventListener('click', function (e) {
      if (dragged) { e.preventDefault(); e.stopPropagation(); dragged = false; }
    }, true);
    strip.addEventListener('dragstart', function (e) { e.preventDefault(); });
  }
  document.querySelectorAll('.journal-strip, .community-strip, .product-row, .media--bottom .media-strip').forEach(enableDragScroll);

  /* ── baris geser produk & community: tombol sebelumnya/berikutnya (alternatif untuk geser), satu kartu per klik ── */
  document.querySelectorAll('[data-slider]').forEach(function (section) {
    var strip = section.querySelector('[data-strip]'), nav = section.querySelector('.slider-nav');
    if (!strip || !nav) return;
    var buttons = nav.querySelectorAll('button');
    function update() {
      var max = strip.scrollWidth - strip.clientWidth;
      nav.hidden = max <= 1;
      buttons[0].disabled = strip.scrollLeft <= 1;
      buttons[1].disabled = strip.scrollLeft >= max - 1;
    }
    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var cards = strip.children;
        // grid produk 2 baris: kartu ke-2 satu kolom dengan kartu ke-1, jadi cari kartu pertama di kolom berikutnya
        var step = 0;
        for (var i = 1; i < cards.length && step <= 1; i++) step = cards[i].offsetLeft - cards[0].offsetLeft;
        if (step <= 1) step = strip.clientWidth;
        strip.scrollBy({ left: step * Number(btn.dataset.dir), behavior: reduceMotion ? 'auto' : 'smooth' });
      });
    });
    strip.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    window.addEventListener('load', update);
    update();
  });

  /* ── baris media di bawah produk (mobile & desktop): satu item per layar, geser otomatis, panah kiri/kanan ──
     Interaksi pengguna (geser/ketuk panah) mereset timer. */
  (function () {
    var strip = document.querySelector('.media--bottom .media-strip');
    if (!strip || strip.children.length < 2) return;
    var items = strip.children, mobile = window.matchMedia('(max-width: 700px)');
    var AUTO_MS = 5000, timer = 0;

    function current() {
      var best = 0, bestDist = Infinity;
      for (var i = 0; i < items.length; i++) {
        var d = Math.abs(items[i].offsetLeft - items[0].offsetLeft - strip.scrollLeft);
        if (d < bestDist) { bestDist = d; best = i; }
      }
      return best;
    }
    function go(i) {
      var n = items.length;
      i = (i + n) % n;   // ujung kanan → kembali ke awal, dan sebaliknya
      strip.scrollTo({ left: items[i].offsetLeft - items[0].offsetLeft, behavior: reduceMotion ? 'auto' : 'smooth' });
      schedule();
    }
    function schedule() {
      clearTimeout(timer);
      if (reduceMotion) return;
      timer = setTimeout(function tick() {
        if (document.hidden) { timer = setTimeout(tick, 1000); return; }
        go(current() + 1);
      }, AUTO_MS);
    }

    var CHEVRON = { prev: 'M15 5l-7 7 7 7', next: 'M9 5l7 7-7 7' };
    var nav = document.createElement('div');
    nav.className = 'media-nav';
    [['prev', 'Previous', -1], ['next', 'Next', 1]].forEach(function (b) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.setAttribute('aria-label', b[1]);
      btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + CHEVRON[b[0]] + '"/></svg>';
      btn.addEventListener('click', function () { go(current() + b[2]); });
      nav.appendChild(btn);
    });
    strip.parentNode.appendChild(nav);

    strip.addEventListener('pointerdown', function () { clearTimeout(timer); });
    var scrollEnd = 0;
    strip.addEventListener('scroll', function () {   // setelah geser manual selesai, mulai hitung ulang
      clearTimeout(timer);
      clearTimeout(scrollEnd);
      scrollEnd = setTimeout(schedule, 150);
    }, { passive: true });
    if (mobile.addEventListener) mobile.addEventListener('change', schedule);
    schedule();
  })();

  /* ── pop-up pembayaran berhasil ─────────────────────── */
  (function () {
    var popup = $('paymentPopup');
    if (!popup) return;

    function clearUrlParams() {
      var url = new URL(window.location.href);
      ['payment_uploaded', 'order', 'invoice_email'].forEach(function (p) { url.searchParams.delete(p); });
      var query = url.searchParams.toString();
      history.replaceState({}, document.title, url.pathname + (query ? '?' + query : ''));
    }
    function closePopup() {
      popup.classList.remove('modal--open');
      popup.classList.add('modal--closing');
      setTimeout(function () { popup.remove(); clearUrlParams(); }, 250);
    }
    on('closePaymentPopup', 'click', closePopup);
    on('closePaymentPopupSecondary', 'click', closePopup);
    popup.querySelector('.modal-backdrop').addEventListener('click', closePopup);
  })();

  /* ── pop-up mata uang ───────────────────────────────── */
  (function () {
    var KEY = 'ddCurrencyPicked', root = document.documentElement, gate = $('currencyGate');
    try {
      if (location.search.indexOf('choose_currency') !== -1) {
        sessionStorage.removeItem(KEY);
        // Buang parameter supaya refresh / kembali tidak membuka pop-up lagi.
        var clean = location.search.replace(/([?&])choose_currency(=[^&]*)?(&|$)/, '$1').replace(/[?&]$/, '');
        history.replaceState(null, '', location.pathname + clean + location.hash);
      }
      if (sessionStorage.getItem(KEY) === '1') root.classList.add('cg-skip');
    } catch (e) {}
    if (!gate || root.classList.contains('cg-skip')) return;

    function picked() { try { sessionStorage.setItem(KEY, '1'); } catch (e) {} }
    document.body.classList.add('cg-lock');
    gate.querySelectorAll('a.cg-opt').forEach(function (a) { a.addEventListener('click', picked); });

    var other = $('cgOther');
    if (other) other.addEventListener('change', function () {
      if (!other.value) return;
      picked();
      location.href = 'set-currency?to=' + encodeURIComponent(other.value);
    });

    // Nama lengkap mata uang; browser tanpa Intl.DisplayNames tetap menampilkan kodenya.
    try {
      var names = new Intl.DisplayNames(['en'], { type: 'currency' });
      gate.querySelectorAll('[data-currency]').forEach(function (el) { el.textContent = names.of(el.dataset.currency); });
      if (other) Array.prototype.forEach.call(other.options, function (o) { if (o.value) o.textContent = o.value + ' — ' + names.of(o.value); });
    } catch (e) {}

    // Esc = tombol tutup (tetap USD).
    gate.addEventListener('keydown', function (e) { if (e.key === 'Escape') gate.querySelector('.cg-close').click(); });

    var dialog = $('cgDialog');
    if (dialog) dialog.focus({ preventScroll: true });
  })();

  /* ── bar pengumuman: sembunyi saat scroll ke bawah, muncul lagi saat scroll ke atas ── */
  (function () {
    var bar = document.querySelector('.announce:not(.announce--inline)');
    if (!bar) return;
    var STEP = 6;   // abaikan getaran scroll kecil supaya bar tidak berkedip
    var lastY = Math.max(window.scrollY, 0), ticking = false;
    function update() {
      var y = Math.max(window.scrollY, 0);   // rubber-band iOS bisa memberi nilai negatif
      ticking = false;
      if (y > bar.offsetHeight && Math.abs(y - lastY) < STEP) return;
      document.body.classList.toggle('announce-hidden', y > bar.offsetHeight && y > lastY);
      lastY = y;
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  })();
})();
