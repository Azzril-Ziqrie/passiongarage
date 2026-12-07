{{-- /links — berdiri sendiri (tanpa navbar toko). Diatur di /admin/dashboard-links. --}}
@php
    use App\Support\LinkPageRules;

    $mode = $page['background'];
    $preset = LinkPageRules::PRESETS[$page['preset']] ?? LinkPageRules::PRESETS['ink'];
    $background = match ($mode) {
        'preset' => $preset[1],
        'color' => $page['color'],
        default => '#111111',
    };
    $light = match ($mode) {
        'preset' => $preset[2],
        'color' => LinkPageRules::isDark($page['color']),
        default => true,
    };
    $links = array_filter($page['links'], static fn (array $l): bool => ! empty($l['active']) && LinkPageRules::isSafeUrl($l['url']));
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>{{ $page['title'] }} — Links</title>
  <meta name="description" content="{{ $page['bio'] }}">
  <meta property="og:title" content="{{ $page['title'] }}">
  <meta property="og:description" content="{{ $page['bio'] }}">
  <meta property="og:image" content="{{ asset(Brand::ICON) }}">
  <link rel="icon" type="image/png" href="{{ asset(Brand::ICON) }}">
  <link rel="stylesheet" href="{{ siteAsset('assets/css/fonts.css') }}">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      min-height: 100vh; min-height: 100dvh;
      font: 400 1rem/1.45 'Helvetica Now Text', 'Helvetica Neue', Helvetica, Arial, sans-serif;
      color: {{ $light ? '#fff' : '#111' }};
      background: #111;
      -webkit-font-smoothing: antialiased;
    }
    .bg { position: fixed; inset: 0; z-index: -1; width: 100%; height: 100%; object-fit: cover; background: {{ $background }}; }
    /* Lapisan gelap supaya teks putih tetap terbaca di atas foto / video terang. */
    .scrim { position: fixed; inset: 0; z-index: -1; background: rgba(0, 0, 0, .55); }
    main {
      max-width: 520px; margin: 0 auto; min-height: 100vh; min-height: 100dvh;
      display: flex; flex-direction: column; align-items: center; text-align: center;
      padding: max(56px, env(safe-area-inset-top)) 20px max(24px, env(safe-area-inset-bottom));
    }
    .mark { width: 88px; height: 88px; border-radius: 50%; background: #fff; display: grid; place-items: center; box-shadow: 0 8px 28px rgba(0, 0, 0, .18); }
    .mark img { width: 56px; height: 56px; object-fit: contain; }
    h1 { margin-top: 18px; font-size: 1.5rem; font-weight: 500; letter-spacing: -.02em; line-height: 1.2; }
    .bio { margin-top: 8px; max-width: 340px; font-size: .9375rem; }
    ul { width: 100%; list-style: none; margin-top: 32px; display: grid; gap: 12px; }
    .link {
      display: flex; align-items: center; justify-content: center; min-height: 58px; padding: 14px 24px;
      border-radius: 999px; background: #fff; color: #111; text-decoration: none; font-weight: 500;
      box-shadow: 0 1px 2px rgba(0, 0, 0, .08), 0 8px 24px rgba(0, 0, 0, .12);
      transition: transform .12s ease-out, background-color .15s;
    }
    .link:hover { background: #ececec; }
    .link:active { transform: scale(.97); }
    a:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
    footer { margin-top: auto; padding-top: 40px; font-size: .8125rem; }
    footer a { color: inherit; display: inline-block; padding: 12px; }
    @media (prefers-reduced-motion: reduce) { video { display: none; } .link { transition: none; } }
  </style>
</head>
<body>
  @if ($mode === 'image')
    <img class="bg" src="{{ asset($page['image']) }}" alt="">
    <div class="scrim"></div>
  @elseif ($mode === 'video')
    {{-- Poster tetap tampil bila video tidak diputar (reduced motion / hemat daya). --}}
    <picture>
      <source media="(max-width: 768px)" srcset="{{ siteAsset('assets/video/hero-mobile-poster.jpg') }}">
      <img class="bg" src="{{ siteAsset('assets/video/hero-poster.jpg') }}" alt="">
    </picture>
    <video class="bg" style="background:none" autoplay muted loop playsinline aria-hidden="true">
      <source media="(max-width: 768px)" src="{{ siteAsset('assets/video/hero-mobile.mp4') }}" type="video/mp4">
      <source src="{{ siteAsset('assets/video/hero.mp4') }}" type="video/mp4">
    </video>
    <div class="scrim"></div>
  @else
    <div class="bg"></div>
  @endif

  <main>
    <div class="mark"><img src="{{ asset(Brand::ICON) }}" alt=""></div>
    <h1>{{ $page['title'] }}</h1>
    @if ($page['bio'] !== '')<p class="bio">{{ $page['bio'] }}</p>@endif

    <ul>
      @foreach ($links as $link)
        <li><a class="link" href="{{ str_starts_with($link['url'], '/') ? url($link['url']) : $link['url'] }}"
               @if (str_starts_with($link['url'], 'http')) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a></li>
      @endforeach
    </ul>

    <footer><a href="{{ url('/') }}">passion-garage.id</a></footer>
  </main>
</body>
</html>
