{{-- Header. Variabel dari layouts.app: $ctx. (dulu navbar.php) --}}
@php
  $currency = ddDisplayCurrency();
  $symbol = ['USD' => '$', 'IDR' => 'RP'][$currency] ?? '';
  // dua huruf pertama kode mata uang = kode negara bendera (IDR → id, USD → us, EUR → eu)
  $flag = strtolower(substr($currency, 0, 2));
@endphp
<header class="navbar{{ $ctx['overlay'] ? ' navbar--overlay' : ' is-solid' }}">
  <div class="nav-left">
    <button class="menu-icon-wrap" id="menuToggle" aria-label="Open menu"><span></span><svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18M3 12h18M3 19h18"/></svg></button>
    {{-- desktop: link langsung menggantikan tombol Menu; arahkan kursor ke section untuk sub kategorinya --}}
    <nav class="nav-links" aria-label="Primary">
      <a class="nav-btn" href="{{ url('shop') }}">Shop all</a>
      @foreach ($ctx['categories'] as $section)
        @continue(empty($section['nav_section']))
        @php $below = \App\Support\CategoryTree::descendants($ctx['categories'], (int) $section['id']); @endphp
        @php
          // satu kolom per sub kategori, berisi kategori di bawahnya
          $columns = [];
          foreach ($below as $cat) {
              if ($cat['depth'] === 0) { $columns[] = ['head' => $cat, 'items' => []]; }
              else { $columns[array_key_last($columns)]['items'][] = $cat; }
          }
        @endphp
        <div class="nav-drop{{ $columns ? ' nav-mega' : '' }}">
          <a class="nav-btn" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $section['slug']) }}"@if ($columns) aria-haspopup="true"@endif>{{ $section['name'] }}</a>
          @if ($columns)
          <div class="nav-mega__panel" style="--cols:{{ min(max(count($columns), 3), 5) }}">
            @foreach ($columns as $column)
              <div class="nav-mega__col">
                <a class="nav-btn nav-mega__head" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $column['head']['slug']) }}">{{ $column['head']['name'] }}</a>
                @if ($column['items'])
                  <a class="nav-btn" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $column['head']['slug']) }}">Shop all</a>
                  @foreach ($column['items'] as $cat)
                    <a class="nav-btn" href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $cat['slug']) }}">{{ $cat['name'] }}</a>
                  @endforeach
                @endif
              </div>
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
    {{-- mobile/tablet: ikon kaca pembesar membuka kolom search di bawah navbar (desktop memakai form inline di bawah) --}}
    <button type="button" class="nav-icon-btn" id="searchToggle" aria-label="Search" aria-expanded="false" aria-controls="mobileSearch"><svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.500 15.500 21 21"/></svg></button>
    <button class="nav-btn" id="openAccountBtn" aria-label="Account"><svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="9.5" r="3.5"/><path d="M5.5 19c1.4-2.6 3.8-4 6.5-4s5.1 1.4 6.5 4"/></svg><span class="nav-text">Account</span></button>
    <form class="search-form" action="{{ $ctx['searchAction'] }}" method="GET" role="search">
      @if ($ctx['category'] !== '')<input type="hidden" name="category" value="{{ $ctx['category'] }}">@endif
      <input type="text" name="search" placeholder="Search" value="{{ $ctx['search'] }}" aria-label="Search products">
      <button type="submit" aria-label="Search">&#8981;</button>
    </form>
    <a class="nav-btn nav-about" href="{{ url('about') }}">About</a>
    <button class="nav-btn" id="openCartBtn" aria-label="Cart"><svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 8.5h14l1 11a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19.500z"/><path d="M9 6a3 3 0 0 1 6 0"/></svg><span class="nav-text">Cart </span><span id="navCartCount" data-count="0">0</span></button>
  </div>

  <form class="mobile-search" id="mobileSearch" action="{{ $ctx['searchAction'] }}" method="GET" role="search">
    @if ($ctx['category'] !== '')<input type="hidden" name="category" value="{{ $ctx['category'] }}">@endif
    <input type="search" name="search" placeholder="Search products" value="{{ $ctx['search'] }}" aria-label="Search products" enterkeyhint="search" autocomplete="off">
    <button type="submit" aria-label="Search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="18" height="18"><circle cx="10.5" cy="10.5" r="6.500"/><path d="M15.500 15.500 21 21"/></svg></button>
  </form>
</header>
