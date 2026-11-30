{{-- Header. Variabel dari layouts.app: $ctx. (dulu navbar.php) --}}
<header class="navbar{{ $ctx['overlay'] ? ' navbar--overlay' : ' is-solid' }}">
  <div class="nav-left">
    <button class="menu-icon-wrap" id="menuToggle" aria-label="Open menu"><span></span></button>
  </div>

  <div class="nav-center">
    <a href="{{ url('/') }}" class="brand-mark" aria-label="{{ Brand::NAME }}"><img src="{{ asset(Brand::MARK) }}" alt="" ></a>
  </div>

  <div class="nav-right">
    <form class="search-form" action="{{ $ctx['searchAction'] }}" method="GET" role="search">
      @if ($ctx['category'] !== '')<input type="hidden" name="category" value="{{ $ctx['category'] }}">@endif
      <input type="text" name="search" placeholder="Search" value="{{ $ctx['search'] }}" aria-label="Search products">
      <button type="submit" aria-label="Search">&#8981;</button>
    </form>
    <a class="nav-btn nav-about" href="{{ url('about') }}">About</a>
    <button class="nav-btn" id="openAccountBtn" aria-label="Account">Account</button>
    <button class="nav-btn" id="openCartBtn" aria-label="Cart">Cart <span id="navCartCount">0</span></button>
  </div>
</header>
