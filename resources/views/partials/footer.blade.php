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
