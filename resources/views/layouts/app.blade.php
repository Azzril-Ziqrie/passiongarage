{{--
  Kerangka halaman storefront PassionGarage (dulu includes/layout.php: siteHeadOpen + siteBodyOpen + siteBodyClose + siteDocClose).

  Pemakaian di view halaman:

    @extends('layouts.app', ['layout' => [
        'title'        => 'Shop',                       // siteHeadOpen 'title'  ('' = hanya nama brand)
        'description'  => '…',                          // meta description
        'image'        => 'assets/images/…',            // og:image (relatif atau https://…)
        'canonical'    => 'https://passion-garage.id/…', // default: path halaman tanpa query
        'noindex'      => true,                         // noindex + tidak dicatat analytics
        'trackProductId' => 12,                         // analytics 'product_view' (halaman produk)
        'jsonLd'       => [ [...schema...] ],           // tambahan JSON-LD
        'css'          => ['assets/css/shop.css'],      // stylesheet halaman (lewat siteAsset())
        'bodyClass'    => 'page-shop',
        'overlay'      => false,                        // navbar transparan di atas hero
        'searchAction' => url('shop'),                  // action form pencarian (default /shop)
        'categoryBase' => url('shop'),                  // basis link kategori di menu (default = searchAction)
        'search'       => $search, 'category' => $category, // default dari query string
        'currencyGate' => $gate,                        // CurrencyService::gateModel() → pop-up mata uang
        'loader'       => true,                         // loading screen logo (hanya beranda)
        'scripts'      => ['assets/js/shop.js'],        // siteBodyClose 'scripts'
    ]])

    @section('head')  …<style>/<script type="application/ld+json"> khusus halaman… @endsection
    @section('before_navbar') …announcement / pop-up (dulu opsi beforeNavbar)… @endsection
    @section('content') <main class="page-main">…</main> @endsection
    @section('scripts') …<script> khusus halaman, setelah site.js (boleh memakai window.Site)… @endsection

  Data `layout` juga boleh dikirim dari controller: view('…', ['layout' => [...]]).
--}}
@php
    $o = $layout ?? [];
    $brandName = \App\Support\Brand::NAME;

    // Analytics: satu catatan per halaman yang bisa diindeks. 'trackProductId' menandai halaman produk.
    if (empty($o['noindex'])) {
        $trackProductId = $o['trackProductId'] ?? null;
        app(\App\Actions\Analytics\TrackAnalyticsEvent::class)->handle(
            $trackProductId ? \App\Actions\Analytics\TrackAnalyticsEvent::EVENT_PRODUCT_VIEW : \App\Actions\Analytics\TrackAnalyticsEvent::EVENT_PAGEVIEW,
            (string) ($o['title'] ?? 'Home'),
            $trackProductId ? (int) $trackProductId : null
        );
    }

    $seo         = app(\App\Support\SeoMeta::class);
    $pageTitle   = isset($o['title']) && $o['title'] !== '' ? $o['title'] . ' — ' . $brandName : $brandName;
    $description = $o['description'] ?? ($brandName . ' — ' . \App\Support\Brand::TAGLINE);
    $origin      = \App\Support\Brand::URL;
    $image       = $o['image'] ?? \App\Support\Brand::ICON;
    $imageUrl    = preg_match('#^https?://#', $image) ? $image : $origin . '/' . ltrim($image, '/');
    $canonical   = $o['canonical'] ?? $seo->canonicalUrl($origin);

    $searchAction = $o['searchAction'] ?? url('shop');
    $ctx = [
        'overlay'      => !empty($o['overlay']),
        'search'       => (string) ($o['search'] ?? trim((string) request()->query('search', ''))),
        'category'     => (string) ($o['category'] ?? trim((string) request()->query('category', ''))),
        'searchAction' => $searchAction,
        'categoryBase' => $o['categoryBase'] ?? $searchAction,
        'categories'   => app(\App\Actions\Catalog\FetchCategories::class)->handle(),
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $pageTitle }}</title>
  <meta name="description" content="{{ $description }}">
  @if (!empty($o['noindex']))<meta name="robots" content="noindex,nofollow">@endif
  <link rel="icon" type="image/png" href="{{ asset(\App\Support\Brand::ICON) }}">
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ $canonical }}">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $description }}">
  <meta property="og:image" content="{{ $imageUrl }}">
  <meta property="og:site_name" content="{{ $brandName }}">
  <meta property="og:locale" content="en_US">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $pageTitle }}">
  <meta name="twitter:description" content="{{ $description }}">
  <meta name="twitter:image" content="{{ $imageUrl }}">
  <link rel="canonical" href="{{ $canonical }}">
  <link rel="preload" href="{{ asset('assets/fonts/HelveticaNowText-Regular.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="{{ siteAsset('assets/css/fonts.css') }}">
  <link rel="stylesheet" href="{{ siteAsset('assets/css/site.css') }}">
  @foreach (($o['css'] ?? []) as $css)
  <link rel="stylesheet" href="{{ siteAsset($css) }}">
  @endforeach
  @foreach ($seo->structuredData($origin, $o['jsonLd'] ?? []) as $schema)
  <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
  @endforeach
  <script>{!! app(\App\Services\CurrencyService::class)->displayJs() !!}</script>
  <script>
    // Animasi masuk hanya bila pengguna tidak minta reduced-motion; dicabut lagi bila Motion gagal dimuat.
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('js');
    @if (!empty($o['currencyGate']))
    try {
      if (location.search.indexOf('choose_currency') === -1 && sessionStorage.getItem('ddCurrencyPicked') === '1')
        document.documentElement.classList.add('cg-skip');
    } catch (e) {}
    @endif
  </script>
@yield('head')
@stack('head')
</head>
<body class="{{ $o['bodyClass'] ?? '' }}">
  @if (!empty($o['loader']))
    @include('partials.loader')
  @endif

  @if (!empty($o['currencyGate']) && is_array($o['currencyGate']))
    @include('partials.currency_gate', ['gate' => $o['currencyGate']])
  @endif

  <div class="overlay" id="overlay"></div>
  <div class="toast-container" id="toastContainer" aria-live="polite"></div>

  @include('partials.menu', ['ctx' => $ctx])
  @include('partials.cart')
  @include('partials.account')
@yield('before_navbar')
  @include('partials.navbar', ['ctx' => $ctx])

@yield('content')

  @include('partials.footer')
  @if (session('cart_ordered'))<script>try { localStorage.removeItem('ppf_cart'); } catch (e) {}</script>@endif
  <script src="{{ siteAsset('assets/js/mini-cart.js') }}"></script>
  <script src="{{ siteAsset('assets/js/vendor/motion.js') }}"></script>
  <script src="{{ siteAsset('assets/js/site.js') }}"></script>
  @foreach (($o['scripts'] ?? []) as $script)
  <script src="{{ siteAsset($script) }}"></script>
  @endforeach
@yield('scripts')
@stack('scripts')
</body>
</html>
