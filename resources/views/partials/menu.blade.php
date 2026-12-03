{{-- Panel menu kiri. Variabel dari layouts.app: $ctx (search, category, searchAction, categoryBase, categories). (dulu includes/partials/menu.php) --}}
<aside class="panel menu-panel" id="menuPanel" aria-label="Main menu">
  <div class="panel-head">
    <button type="button" class="panel-close menu-close" id="closeMenu" aria-label="Close menu"></button>
  </div>
  <div class="menu-body">
    <form class="menu-search" action="{{ $ctx['searchAction'] }}" method="GET" role="search">
      @if ($ctx['category'] !== '')<input type="hidden" name="category" value="{{ $ctx['category'] }}">@endif
      <input type="text" name="search" placeholder="Search" value="{{ $ctx['search'] }}" aria-label="Search products">
      <button type="submit" aria-label="Search">&#8594;</button>
    </form>

    <nav class="menu-nav">
      <div class="dropdown">
        <button class="dropdown-toggle" aria-expanded="false">Shop</button>
        <div class="dropdown-menu">
          <a href="{{ url('shop') }}">All</a>
          @foreach ($ctx['categories'] as $cat)
            <a href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $cat['slug']) }}" style="padding-left:{{ $cat['depth'] * 16 }}px">{{ sentenceCase((string) $cat['name']) }}</a>
          @endforeach
        </div>
      </div>
      <a href="{{ url('lookbook') }}">Lookbook</a>
      <a href="{{ url('blogs') }}">Blogs</a>
      <a href="{{ url('about') }}">About</a>
      <a href="{{ url('/?choose_currency=1') }}">Currency ({{ ddDisplayCurrency() }})</a>
      <button id="openAccountBtnMobile">Account</button>
    </nav>
  </div>
</aside>
