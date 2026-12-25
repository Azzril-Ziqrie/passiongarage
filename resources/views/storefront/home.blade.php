{{-- Beranda (dulu index.php). Data: App\Actions\Storefront\BuildHomePage. --}}
@use('App\Actions\Storefront\BuildHomePage')
@extends('layouts.app', ['layout' => [
    'description'  => Brand::NAME . ' — ' . Brand::TAGLINE,
    'image'        => $heroPoster,
    'css'          => ['assets/css/home.css'],
    'currencyGate' => $gate,
    'bodyClass'    => 'home' . ($announce ? ' has-announce' : ''),
    'overlay'      => true,  // header transparan di atas banner, solid setelah scroll
    'searchAction' => url('/'),
    'categoryBase' => url('/'),
    'search'       => $search,
    'category'     => $category,
    'loader'       => !$isFiltered, // loading screen logo hanya di beranda, bukan saat filter kategori/pencarian
    'scripts'      => ['assets/js/home.js'],
]])

@section('head')
  <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection

@section('before_navbar')
@include('partials.announcement', ['announce' => $announce])
@if ($paymentUploaded)
  <div id="paymentPopup" class="modal modal--open" role="dialog" aria-modal="true" aria-labelledby="paymentPopupTitle">
    <div class="modal-backdrop"></div>
    <div class="modal-dialog">
      <button type="button" class="modal-close" id="closePaymentPopup" aria-label="Close">×</button>
      <div class="modal-eyebrow"><img src="{{ asset(Brand::LOGO) }}" alt="{{ Brand::NAME }}"></div>
      <h2 class="modal-title" id="paymentPopupTitle">Invoice sent to your email</h2>
      <p class="modal-text">Your payment was received. The invoice is on its way to your inbox and your order is now being processed.</p>
      @if ($orderUploaded !== '')
        <div class="modal-meta"><span>Order number</span><strong>{{ $orderUploaded }}</strong></div>
      @endif
      <div class="modal-actions">
        <button type="button" id="closePaymentPopupSecondary" class="button">Continue shopping</button>
      </div>
    </div>
  </div>
@endif
@endsection

@section('content')
  <main class="home-main">
    @if ($heroSlides)
    <section class="hero" aria-label="Featured">
      <div class="hero-slides">
        @foreach ($heroSlides as $i => $slide)
          @php $path = (string) $slide['image']; @endphp
          @if (\App\Support\MediaFiles::isVideo($path))
        {{-- src dipilih JS: versi HP kalau ada --}}
        <video class="hero-slide hero-slide--video{{ $path === BuildHomePage::HERO_DEFAULT_VIDEO ? ' hero-slide--default' : '' }}" muted playsinline preload="metadata" aria-hidden="true"
               data-src="{{ siteAsset($path) }}" data-src-mobile="{{ siteAsset(($slide['image_mobile'] ?? '') ?: $path) }}"></video>
          @else
            @php $small = preg_replace('~(banner-\d+)\.jpg$~', '$1-960.jpg', $path); @endphp
        <img class="hero-slide"
             src="{{ asset($path) }}"
             @if ($small !== $path) srcset="{{ asset($small) }} 960w, {{ asset($path) }} 1920w" sizes="100vw" @endif
             width="1920" height="1080"
             alt="{{ $slide['title'] ?: ($i === 0 ? Brand::NAME : '') }}"
             {!! $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!} decoding="async">
          @endif
        @endforeach
      </div>
      <script>
      (function () {
        var slides = document.currentScript.previousElementSibling.children, cur = 0, timer = null;
        var mobile = matchMedia('(max-width: 768px)');
        var still = matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Gambar tampil HERO_INTERVAL ms; video diputar sampai habis lalu lanjut ke slide berikutnya.
        function pickSrc(v) {
          var src = mobile.matches ? v.dataset.srcMobile : v.dataset.src;
          if (v.getAttribute('src') !== src) v.src = src;
        }
        function next() {
          var prev = slides[cur];
          prev.classList.remove('is-active');
          cur = (cur + 1) % slides.length;
          show();
          if (prev.tagName === 'VIDEO') setTimeout(function () { prev.pause(); }, 1300); // tunggu fade selesai
        }
        function show() {
          clearTimeout(timer);
          var s = slides[cur];
          s.classList.add('is-active');
          if (s.tagName === 'VIDEO' && !still) {
            pickSrc(s);
            s.currentTime = 0;
            s.loop = slides.length === 1; // satu video saja: ulangi terus
            s.onended = next;
            s.play().catch(function () { timer = setTimeout(next, {{ BuildHomePage::HERO_INTERVAL }}); });
          } else if (slides.length > 1) {
            if (s.tagName === 'VIDEO') pickSrc(s); // reduced motion: tampilkan frame pertama
            timer = setTimeout(function wait() {
              if (document.hidden) { timer = setTimeout(wait, 1000); return; }
              next();
            }, {{ BuildHomePage::HERO_INTERVAL }});
          }
        }
        // reduced motion: lewati video, mulai dari gambar pertama
        if (still) { for (var i = 0; i < slides.length; i++) if (slides[i].tagName !== 'VIDEO') { cur = i; break; } }
        mobile.addEventListener && mobile.addEventListener('change', function () {
          var s = slides[cur];
          if (s.tagName === 'VIDEO' && !still) { pickSrc(s); s.play().catch(function () {}); }
        });
        show();
        // Kembali lewat Back: sebagian browser HP membiarkan video berhenti (hero tampak kosong).
        addEventListener('pageshow', function (e) {
          var s = slides[cur];
          if (e.persisted && s.tagName === 'VIDEO' && !still) s.play().catch(function () {});
        });
      })();
      </script>
    </section>
    @endif

    @if ($journal)
      @include('partials.home_journal', ['journal' => $journal])
    @endif

    {{-- tulisan berjalan di bawah banner (diatur dari /admin/dashboard-announcement) --}}
    @if ($tickerAnnounce)
    <div class="ticker-bar">
      @include('partials.announcement', ['announce' => $tickerAnnounce, 'inline' => true])
    </div>
    @endif

    @if ($mediaTop)
    <section class="media" aria-label="Highlights">{!! $mediaTop !!}</section>
    @endif

    <div class="category-bar">
      <nav class="category-nav" aria-label="Categories">
        <a href="{{ url('/') }}/#products" class="{{ !$isFiltered ? 'active' : '' }}">Shop all</a>
        @foreach (array_filter($categories, static fn (array $c): bool => !empty($c['show_in_bar'])) as $cat)
          <a href="{{ url('/') }}/?category={{ urlencode((string) $cat['slug']) }}#products" class="{{ $category === (string) $cat['slug'] ? 'active' : '' }}">{{ sentenceCase((string) $cat['name']) }}</a>
        @endforeach
      </nav>
    </div>

    <section class="shelf" id="products" aria-label="Products">
      <div class="shelf-head">
        @if ($isFiltered)
          <div class="shelf-title">
            @if ($category !== '')Category: {{ BuildHomePage::slugToLabel($category) }}@endif
            @if ($search !== ''){{ $category !== '' ? ' · ' : '' }}Search: {{ strtoupper($search) }}@endif
            — <a class="link-u" href="{{ url('/') }}">Clear</a>
          </div>
        @else
          <div class="shelf-title">Products ({{ count($products) }})</div>
        @endif
      </div>

      @if (!$products)
        <p class="empty-text">
          @if ($isFiltered)
            No products found{!! $search !== '' ? ' matching “' . e($search) . '”' : '' !!}{!! $category !== '' ? ' in ' . e(BuildHomePage::slugToLabel($category)) : '' !!}.
          @else
            No products yet.
          @endif
        </p>
      @elseif ($productsBefore)
        {{-- beranda: baris produk (lihat partial); hasil filter/pencarian: grid biasa --}}
        @if ($isFiltered)
        <div class="product-grid">
          @foreach ($productsBefore as $product)
            {!! renderProductCard($product) !!}
          @endforeach
        </div>
        @else
          @include('partials.product_lanes', ['items' => $productsBefore])
        @endif
      @endif
      @if (!$isFiltered && $products && !($community && $productsAfter))
        <div class="shop-all"><a class="btn" href="{{ url('shop') }}">Shop All</a></div>
      @endif
    </section>

    @include('partials.announcement', ['announce' => $communityAnnounce, 'inline' => true])

    @if ($community)
      @include('partials.home_community', ['community' => $community, 'title' => $communityTitle])

      @if ($productsAfter)
      <section class="shelf" aria-label="More products">
        @include('partials.product_lanes', ['items' => $productsAfter])
        <div class="shop-all"><a class="btn" href="{{ url('shop') }}">Shop All</a></div>
      </section>
      @endif
    @endif

    @if ($mediaBottom)
    <section class="media media--bottom" aria-label="More">{!! $mediaBottom !!}</section>
    @endif
  </main>
@endsection

@section('scripts')
@if ($notFound)
  <script>
    // Halaman yang diketik tidak ada: beri tahu sekali, lalu bersihkan ?notfound dari URL supaya refresh tidak mengulang.
    Site.showToast('That page doesn’t exist, so we brought you home.');
    history.replaceState(null, '', location.pathname + location.search.replace(/[?&]notfound=1/, '').replace(/^&/, '?') + location.hash);
  </script>
@endif
@endsection
