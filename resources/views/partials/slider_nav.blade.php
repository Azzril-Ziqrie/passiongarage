{{-- Tombol sebelumnya/berikutnya untuk baris geser ([data-slider] + [data-strip]). Dimunculkan home.js hanya kalau barisnya bisa digeser. Variabel: $what. --}}
<div class="slider-nav" hidden>
  <button type="button" data-dir="-1" aria-label="Previous {{ $what }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></button>
  <button type="button" data-dir="1" aria-label="Next {{ $what }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
</div>
