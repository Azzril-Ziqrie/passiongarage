{{--
  Kerangka halaman admin (chrome bersama admin/*.php lama: <head>, topbar, sidebar opsional, admin-theme.css).
  Setiap halaman admin lama punya <style> inline sendiri lalu admin-theme.css (yang me-restyle semuanya) —
  pola itu dipertahankan: CSS halaman masuk @section('styles') dan dicetak SEBELUM admin-theme.css.

  Pemakaian:

    @extends('layouts.admin', ['admin' => [
        'title'    => 'Free Shipping',          // <title>Free Shipping — PassionGarage Admin</title>
        'label'    => 'Free shipping',          // teks kanan topbar default (<span class="nav-link">)
        'css'      => ['analytics-panels.css'], // CSS tambahan dari public/admin/ (diberi ?v=mtime)
        'sidebar'  => true,                     // sidebar navigasi seperti /admin/dashboard
        'active'   => url('admin/dashboard'),   // link sidebar yang aktif
        'pendingOrders' => 3,                   // badge Orders di sidebar (default: dihitung otomatis)
        'noindex'  => true,                     // <meta name="robots" content="noindex,nofollow">
        'bare'     => true,                     // tanpa topbar (mis. halaman login)
    ]])

    @section('styles') <style>…CSS halaman…</style> @endsection
    @section('topbar_left') …ganti link kiri topbar (default: Dashboard + Storefront)… @endsection
    @section('topbar_right') …ganti isi kanan topbar… @endsection
    @section('topbar') …ganti seluruh <header class="topbar"> … @endsection
    @section('content') <main class="wrap">…</main> @endsection
    @section('scripts') <script>…</script> @endsection

  Form POST admin: tambahkan @csrf (Laravel). Middleware route: 'admin.auth'.
--}}
@php
    $a = $admin ?? [];
    $brandName = \App\Support\Brand::NAME;
    $withSidebar = !empty($a['sidebar']);
    $navGroups = $withSidebar
        ? \App\Support\AdminNavigation::groups((int) ($a['pendingOrders'] ?? \App\Support\AdminNavigation::pendingOrdersCount()))
        : [];
    $activeHref = $a['active'] ?? url()->current();
    $adminCss = static function (string $file): string {
        $absolute = public_path('admin/' . $file);
        return asset('admin/' . $file) . '?v=' . (is_file($absolute) ? filemtime($absolute) : '1');
    };
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @if (!empty($a['noindex']))<meta name="robots" content="noindex,nofollow">@endif
  <title>{{ isset($a['title']) && $a['title'] !== '' ? $a['title'] . ' — ' : '' }}{{ $brandName }} Admin</title>
@yield('styles')
@stack('styles')
  @if ($withSidebar)
  <style>
    /* ── SIDEBAR (dulu inline di admin/dashboard.php) ─────────────────── */
    .shell { display: grid; grid-template-columns: 264px minmax(0, 1fr); align-items: start; }
    .sidebar {
      position: sticky; top: 64px; height: calc(100vh - 64px); overflow-y: auto; overscroll-behavior: contain;
      padding: 18px 12px 28px;
      background: rgba(255, 255, 255, .72);
      -webkit-backdrop-filter: saturate(180%) blur(20px); backdrop-filter: saturate(180%) blur(20px);
      border-right: 1px solid var(--line);
    }
    .side-group + .side-group { margin-top: 18px; }
    .side-group h2 { margin: 0 12px 6px; font-size: 11px; font-weight: 600; letter-spacing: .02em; color: var(--muted); }
    .side-link {
      position: relative; display: flex; align-items: center; gap: 12px;
      padding: 9px 12px; border-radius: 10px; font-size: 14px; font-weight: 500; letter-spacing: -.005em;
      color: var(--text); transition: background .2s var(--spring), transform .1s ease-out;
    }
    .side-link:hover { background: rgba(0, 0, 0, .05); }
    .side-link:active { transform: scale(.97); }
    .side-link.active { background: rgba(0, 0, 0, .08); font-weight: 600; }
    .side-link svg { flex: none; width: 19px; height: 19px; color: var(--muted); transition: color .2s; }
    .side-link:hover svg, .side-link.active svg { color: var(--text); }
    .side-link span { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .side-badge { flex: none; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 999px; background: var(--amber); color: #fff; font-size: 11px; font-weight: 700; display: inline-grid; place-items: center; }
    .side-toggle, .side-scrim { display: none; }
    .side-toggle { width: 38px; height: 38px; border: 0; border-radius: 10px; background: transparent; color: var(--text); cursor: pointer; place-items: center; }
    .side-toggle:hover { background: rgba(0, 0, 0, .05); }
    .side-toggle:active { transform: scale(.94); }
    .side-toggle svg { width: 22px; height: 22px; }
    .ic { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    @media (max-width: 980px) {
      .shell { display: block; }
      .side-toggle { display: inline-grid; }
      .topbar .logo { margin-right: auto; }
      .sidebar {
        position: fixed; z-index: 30; top: 0; left: 0; bottom: 0; width: min(300px, 84vw); height: auto;
        padding-top: 20px; background: rgba(255, 255, 255, .86); box-shadow: 0 0 60px rgba(0, 0, 0, .18);
        transform: translateX(-102%); visibility: hidden;
        transition: transform .4s var(--spring), visibility 0s .4s;
      }
      body.side-open .sidebar { transform: none; visibility: visible; transition: transform .4s var(--spring), visibility 0s; }
      .side-scrim { display: block; position: fixed; inset: 0; z-index: 25; background: rgba(0, 0, 0, .32); opacity: 0; pointer-events: none; transition: opacity .3s ease; }
      body.side-open .side-scrim { opacity: 1; pointer-events: auto; }
      body.side-open { overflow: hidden; }
    }
    @media (max-width: 980px) and (prefers-reduced-motion: reduce) {
      .sidebar { transition: opacity .2s ease, visibility 0s !important; transform: none !important; opacity: 0; }
      body.side-open .sidebar { opacity: 1; }
    }
    @media (prefers-reduced-transparency: reduce) {
      .sidebar { background: #fff !important; -webkit-backdrop-filter: none; backdrop-filter: none; }
    }
  </style>
  @endif
  <link rel="stylesheet" href="{{ asset('admin/admin-theme.css') }}?v=1">
  @foreach (($a['css'] ?? []) as $css)
  <link rel="stylesheet" href="{{ $adminCss($css) }}">
  @endforeach
@yield('head')
</head>
<body class="{{ $a['bodyClass'] ?? '' }}">
@if ($withSidebar)
  <!-- icon sprite -->
  <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <symbol id="i-bag" viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></symbol>
    <symbol id="i-truck" viewBox="0 0 24 24"><path d="M2 6h11v10H2zM13 10h4l4 3v3h-8"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></symbol>
    <symbol id="i-box" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></symbol>
    <symbol id="i-tag" viewBox="0 0 24 24"><path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/></symbol>
    <symbol id="i-folder" viewBox="0 0 24 24"><path d="M3 6a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></symbol>
    <symbol id="i-percent" viewBox="0 0 24 24"><path d="M19 5L5 19"/><circle cx="7" cy="7" r="2.2"/><circle cx="17" cy="17" r="2.2"/></symbol>
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="i-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M21 16l-5-5-9 9"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21V5"/></symbol>
    <symbol id="i-doc" viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4M9 12h6M9 16h6"/></symbol>
    <symbol id="i-key" viewBox="0 0 24 24"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3"/></symbol>
    <symbol id="i-go" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></symbol>
    <symbol id="i-dash" viewBox="0 0 24 24"><path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/></symbol>
    <symbol id="i-mail" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></symbol>
    <symbol id="i-card" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
  </svg>
@endif

@if (empty($a['bare']))
@hasSection('topbar')
  @yield('topbar')
@else
  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar__left">
      @if ($withSidebar)
      <button type="button" class="side-toggle" id="sideToggle" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><svg class="ic"><use href="#i-menu"/></svg></button>
      @endif
      @hasSection('topbar_left')
        @yield('topbar_left')
      @else
        @unless ($withSidebar)<a href="{{ url('admin/dashboard') }}" class="nav-link">Dashboard</a>@endunless
        <a href="{{ url('/') }}" class="nav-link">Storefront</a>
      @endif
    </div>
    <a href="{{ url('admin/dashboard') }}" class="logo" aria-label="{{ $brandName }} Admin">
      <span class="brand"><span class="brand__name">{{ $brandName }}</span></span>
    </a>
    <div class="topbar__right">
      @hasSection('topbar_right')
        @yield('topbar_right')
      @elseif ($withSidebar)
        <a href="{{ url('admin/logout') }}" class="nav-link">Logout</a>
      @elseif (!empty($a['label']))
        <span class="nav-link">{{ $a['label'] }}</span>
      @endif
    </div>
  </header>
@endif
@endif

@if ($withSidebar)
  <div class="side-scrim" id="sideScrim"></div>
  <div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="Admin navigation">
    <nav>
      @foreach ($navGroups as $groupLabel => $links)
        <div class="side-group">
          <h2>{{ $groupLabel }}</h2>
          @foreach ($links as [$href, $icon, $label, $badge])
            @php $isActive = $href === $activeHref; @endphp
            <a href="{{ $href }}" class="side-link{{ $isActive ? ' active' : '' }}"@if ($isActive) aria-current="page"@endif @if ($href === \App\Support\AdminNavigation::CHANGE_PASSWORD_HREF) id="openChangePassword"@endif>
              <svg class="ic"><use href="#{{ $icon }}"/></svg>
              <span>{{ $label }}</span>
              @if ($badge)<em class="side-badge" style="font-style:normal">{{ (int) $badge }}</em>@endif
            </a>
          @endforeach
        </div>
      @endforeach
    </nav>
  </aside>

@yield('content')
  </div>

  <script>
    (function () {
      var toggle = document.getElementById('sideToggle');
      var scrim = document.getElementById('sideScrim');
      function setSide(open) {
        document.body.classList.toggle('side-open', open);
        if (toggle) toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      if (toggle) toggle.addEventListener('click', function () { setSide(!document.body.classList.contains('side-open')); });
      if (scrim) scrim.addEventListener('click', function () { setSide(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setSide(false); });
      document.querySelectorAll('.side-link').forEach(function (a) { a.addEventListener('click', function () { setSide(false); }); });
    })();
  </script>
@else
@yield('content')
@endif
@yield('scripts')
@stack('scripts')
</body>
</html>
