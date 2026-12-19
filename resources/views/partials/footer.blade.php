{{-- Footer storefront + newsletter (POST ke /newsletter, JSON {success, message}). (dulu footer.php) --}}
<footer class="site-footer" aria-label="Site footer">
  <div class="footer-inner">
    <nav class="footer-links-row" aria-label="Information">
      <div class="footer-group">
        <a href="{{ url('shipping') }}">Shipping &amp; Returns</a>
        <a href="{{ url('faq') }}">FAQ</a>
        <a href="{{ url('privacy') }}">Privacy</a>
        <a href="{{ url('terms') }}">Terms of Service</a>
      </div>
      <div class="footer-group">
        <a href="{{ url('about') }}">About</a>
        <a href="{{ url('contact') }}">Contact Us</a>
        @if (Brand::INSTAGRAM !== '')
        <a href="{{ Brand::INSTAGRAM }}" target="_blank" rel="noopener">Instagram</a>
        @endif
        @if (Brand::WHATSAPP !== '')
        <a class="footer-wa" href="{{ Brand::WHATSAPP }}" target="_blank" rel="noopener" aria-label="WhatsApp"><svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.47 15.05L2 22l5.1-1.34A9.9 9.9 0 1 0 12.04 2zm0 1.8a8.1 8.1 0 1 1-4.13 15.07l-.3-.18-3.02.79.8-2.95-.2-.31A8.1 8.1 0 0 1 12.04 3.8zM8.6 7.6c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.06 3.3 5.1 4.5 2.52 1 3.04.8 3.58.75.55-.05 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35-.3-.15-1.77-.87-2.04-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.27-.47-2.42-1.5-.9-.8-1.5-1.78-1.67-2.08-.17-.3-.02-.46.13-.6.14-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.2-.24-.58-.49-.5-.67-.51z"/></svg></a>
        @endif
      </div>
    </nav>

    @if (Brand::NEWSLETTER)
    <form class="footer-news" id="footerNewsletter" action="{{ url('newsletter') }}" method="post" novalidate>
      <label class="footer-news__title" for="footerNewsEmail">Subscribe to the newsletter</label>
      <div class="footer-news__row">
        <input class="footer-news__input" id="footerNewsEmail" name="email" type="email" inputmode="email"
               autocomplete="email" placeholder="Email address" maxlength="190" required>
        <button class="footer-news__btn" type="submit">Subscribe</button>
      </div>
      <input type="text" name="company" tabindex="-1" autocomplete="off" aria-hidden="true" class="footer-news__hp">
      <p class="footer-news__msg" id="footerNewsMsg" role="status" aria-live="polite"></p>
    </form>
    @endif

    <a class="footer-brand" href="{{ url('/') }}" aria-label="{{ Brand::NAME }}"><img src="{{ asset(Brand::LOGO) }}" alt=""></a>

    <div class="footer"><span class="footer-copy">© {{ date('Y') }} {{ Brand::NAME }}. All rights reserved. Development by <a class="footer-credit" href="https://cantum-studio.site" target="_blank" rel="noopener">Cantum Studio</a></span></div>
  </div>
</footer>
<script>
// Copyright satu baris: kalau masih lebih lebar dari footer (font/layar sangat sempit), kecilkan hurufnya sampai muat.
(function () {
  var el = document.querySelector('.footer-copy');
  if (!el) return;
  function fit() {
    el.style.fontSize = '';
    var box = el.parentNode.clientWidth, size = parseFloat(getComputedStyle(el).fontSize);
    while (el.scrollWidth > box && size > 7) { size -= 0.25; el.style.fontSize = size + 'px'; }
  }
  fit();
  addEventListener('resize', fit);
  document.fonts && document.fonts.ready.then(fit);
})();
</script>
@if (Brand::NEWSLETTER)
<script>
(function () {
  'use strict';
  var form = document.getElementById('footerNewsletter');
  if (!form) { return; }
  var input = document.getElementById('footerNewsEmail');
  var msg   = document.getElementById('footerNewsMsg');
  var btn   = form.querySelector('.footer-news__btn');

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!input.value.trim() || !input.checkValidity()) {
      msg.textContent = 'Please enter a valid email address.';
      msg.className = 'footer-news__msg is-error';
      input.focus();
      return;
    }
    btn.disabled = true;
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        msg.textContent = d.message || '';
        msg.className = 'footer-news__msg ' + (d.success ? 'is-ok' : 'is-error');
        if (d.success) { form.reset(); }
      })
      .catch(function () {
        msg.textContent = 'Something went wrong. Please try again.';
        msg.className = 'footer-news__msg is-error';
      })
      .then(function () { btn.disabled = false; });
  });
})();
</script>
@endif
