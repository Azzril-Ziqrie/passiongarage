{{-- Header. Variabel dari layouts.app: $ctx. (dulu navbar.php) --}}
@php
  $currency = ddDisplayCurrency();
  $symbol = ['USD' => '$', 'IDR' => 'RP'][$currency] ?? '';
  // dua huruf pertama kode mata uang = kode negara bendera (IDR → id, USD → us, EUR → eu)
  $flag = strtolower(substr($currency, 0, 2));
@endphp
<header class="navbar{{ $ctx['overlay'] ? ' navbar--overlay' : ' is-solid' }}">
  <div class="nav-left">
    <button class="menu-icon-wrap" id="menuToggle" aria-label="Open menu"><span></span></button>
    {{-- desktop: link langsung menggantikan tombol Menu; arahkan kursor ke section untuk sub kategorinya --}}
    <nav class="nav-links" aria-label="Primary">
      <a class="nav-btn" href="{{ url('shop') }}">Shop all</a>
      @foreach ($ctx['categories'] as $section)
        @continue(!in_array($section['slug'], \App\Support\CategoryTree::NAV_SECTIONS, true))
        @php $below = \App\Support\CategoryTree::descendants($ctx['categories'], (int) $section['id']); @endphp
        <div class="nav-drop">
          <a class="nav-btn" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $section['slug']) }}"@if ($below) aria-haspopup="true"@endif>{{ $section['name'] }}</a>
          @if ($below)
          <div class="nav-drop__menu">
            @foreach ($below as $cat)
              <a class="nav-btn nav-drop__item--{{ $cat['depth'] }}" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $cat['slug']) }}">{{ $cat['name'] }}</a>
            @endforeach
          </div>
          @endif
        </div>
      @endforeach
    </nav>
  </div>

  <div class="nav-center">
    <a href="{{ url('/') }}" class="brand-mark" aria-label="{{ Brand::NAME }}"><img src="{{ asset(Brand::MARK) }}" alt="" ></a>
  </div>

  <div class="nav-right">
    <a class="nav-btn nav-currency" href="{{ url('/?choose_currency=1') }}" aria-label="Change currency ({{ $currency }})">
      <img src="https://flagcdn.com/w80/{{ $flag }}.png" alt="" width="24" height="16" onerror="this.style.display='none'">
      {{ trim($currency . ' ' . $symbol) }}
    </a>
    <button class="nav-btn" id="openAccountBtn" aria-label="Account">Account</button>
    <form class="search-form" action="{{ $ctx['searchAction'] }}" method="GET" role="search">
      @if ($ctx['category'] !== '')<input type="hidden" name="category" value="{{ $ctx['category'] }}">@endif
      <input type="text" name="search" placeholder="Search" value="{{ $ctx['search'] }}" aria-label="Search products">
      <button type="submit" aria-label="Search">&#8981;</button>
    </form>
    <a class="nav-btn nav-about" href="{{ url('about') }}">About</a>
    <button class="nav-btn" id="openCartBtn" aria-label="Cart">Cart <span id="navCartCount">0</span></button>
  </div>
</header>
