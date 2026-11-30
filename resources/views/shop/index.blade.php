{{-- Halaman Shop (dulu shop.php). Data dari App\Actions\Shop\BuildShopPage. --}}
@use('App\Actions\Shop\BuildShopPage')
@extends('layouts.app', ['layout' => [
    'title'        => 'Shop',
    'description'  => 'Shop ' . \App\Support\Brand::NAME . ' — ' . \App\Support\Brand::TAGLINE,
    'css'          => ['assets/css/shop.css'],
    'bodyClass'    => 'page-shop',
    'searchAction' => url('shop'),
    'categoryBase' => url('shop'),
    'search'       => $search,
    'category'     => $category,
    'scripts'      => ['assets/js/shop.js'],
]])

@section('content')
<main class="page-main">
  <section class="shop" aria-label="Shop">
    <h1 class="sr-only">Shop</h1>

    <div class="shop-bar">
      <span class="shop-count" aria-live="polite">{{ count($products) }} {{ count($products) === 1 ? 'product' : 'products' }}</span>

      <details class="shop-menu shop-menu--category">
        <summary aria-label="Filter by category">
          <span class="shop-menu__label">Category</span>
          @if ($categoryLabel !== '')<span class="shop-menu__value">{{ $categoryLabel }}</span>@endif
          <svg class="shop-menu__chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M2 4.5l4 4 4-4"/></svg>
        </summary>
        <div class="shop-menu__panel" role="menu">
          <a role="menuitemradio" aria-checked="{{ $category === '' ? 'true' : 'false' }}"
             class="shop-menu__cat{{ $category === '' ? ' is-active' : '' }}"
             href="{{ BuildShopPage::shopUrl($current, ['category' => null]) }}">
            <span class="shop-menu__thumb">@if ($allThumb !== '')<img src="{{ $allThumb }}" alt="" loading="lazy" decoding="async">@endif</span>
            <span class="shop-menu__text">All</span>
            <span class="shop-menu__n">{{ count($catalog) }}</span>
          </a>
          @foreach ($categories as $cat)
            @php
                $slug     = (string) $cat['slug'];
                $isActive = $category === $slug;
                $thumb    = $categoryThumb[$slug] ?? '';
            @endphp
            @continue(!$isActive && empty($categoryCount[$slug]))
            <a role="menuitemradio" aria-checked="{{ $isActive ? 'true' : 'false' }}"
               class="shop-menu__cat{{ $isActive ? ' is-active' : '' }}"
               href="{{ BuildShopPage::shopUrl($current, ['category' => $slug]) }}">
              <span class="shop-menu__thumb">@if ($thumb !== '')<img src="{{ $thumb }}" alt="" loading="lazy" decoding="async">@endif</span>
              <span class="shop-menu__text">{{ sentenceCase((string) $cat['name']) }}</span>
              <span class="shop-menu__n">{{ (int) ($categoryCount[$slug] ?? 0) }}</span>
            </a>
          @endforeach
        </div>
      </details>

      <details class="shop-menu shop-menu--sort">
        <summary aria-label="Sort products">
          <span class="shop-menu__label">Sort</span>
          <svg class="shop-menu__plus" viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M1 6h10"/></svg>
        </summary>
        <div class="shop-menu__panel" role="menu">
          @foreach ($sorts as $key => $label)
            <a role="menuitemradio" aria-checked="{{ $key === $sort ? 'true' : 'false' }}"
               class="{{ $key === $sort ? 'is-active' : '' }}"
               href="{{ BuildShopPage::shopUrl($current, ['sort' => $key]) }}">{{ $label }}</a>
          @endforeach
        </div>
      </details>
    </div>

    @if ($search !== '')
      <p class="shop-filter">
        Search: <strong>{{ $search }}</strong>
        <a class="link-u" href="{{ BuildShopPage::shopUrl($current, ['search' => null]) }}">Clear</a>
      </p>
    @endif

    @if (!$products)
      <p class="empty-text">{{ $isFiltered ? 'No products match your filters.' : 'No active products yet.' }}</p>
    @else
      <div class="product-grid shop-grid" id="shopGrid">
        @foreach ($products as $product)
          {!! renderProductCard($product) !!}
        @endforeach
      </div>
    @endif
  </section>
</main>
@endsection
