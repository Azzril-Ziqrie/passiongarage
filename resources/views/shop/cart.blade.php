{{-- Halaman keranjang pelanggan login (dulu cart.php). Data dari App\Actions\Shop\BuildCartPage. --}}
@extends('layouts.app', ['layout' => [
    'title'        => 'Cart',
    'noindex'      => true,
    'bodyClass'    => 'page-cart',
    'searchAction' => url('shop'),
]])

@section('head')
  <style>
    .cart-wrap { max-width: 960px; }
    .cart-wrap .alert { margin-bottom: 20px; }
    .cart-empty-page { padding: 48px 0; color: var(--mute); }
    .cart-empty-page .btn { margin-top: 20px; }

    .cart-row {
      display: grid;
      grid-template-columns: 110px minmax(0, 1fr) auto;
      gap: 20px;
      align-items: start;
      padding: 20px 0;
      border-top: 1px solid var(--line);
    }
    .cart-row:last-child { border-bottom: 1px solid var(--line); }
    .cart-media {
      display: block;
      aspect-ratio: 3 / 4;
      background: var(--tile);
      overflow: hidden;
    }
    .cart-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cart-name { font-size: 13px; font-weight: 500; line-height: 1.4; margin-bottom: 6px; }
    .cart-price { font-size: 13px; }
    .cart-meta { margin-top: 6px; font-size: 12px; color: var(--mute); }
    .cart-side { display: flex; flex-direction: column; align-items: flex-end; gap: 14px; }
    .cart-qty { font-size: 12px; color: var(--mute); }
    .cart-remove {
      border: 0; background: none; padding: 0; min-height: 44px; cursor: pointer;
      font-size: 12px; color: var(--ink); text-decoration: underline; text-underline-offset: 3px;
    }
    .cart-remove:hover { color: var(--mute); }

    .cart-summary {
      display: flex; justify-content: flex-end; align-items: center; gap: 28px;
      margin-top: 28px;
    }
    .cart-total { font-size: 14px; font-weight: 500; }

    @media (max-width: 560px) {
      .cart-row { grid-template-columns: 84px minmax(0, 1fr); gap: 14px; }
      .cart-side { grid-column: 1 / -1; flex-direction: row; justify-content: space-between; align-items: center; }
      .cart-summary { flex-direction: column; align-items: stretch; gap: 14px; }
      .cart-summary .btn { width: 100%; }
    }
  </style>
@endsection

@section('content')
  <main class="page-main">
    <div class="page-wrap cart-wrap">
      <h1 class="page-title">Cart{{ $cartCount > 0 ? ' (' . (int) $cartCount . ')' : '' }}</h1>

      @if ($message !== '')
        <div class="alert alert--ok" role="status">{{ $message }}</div>
      @endif
      @if ($error !== '')
        <div class="alert alert--error" role="alert">{{ $error }}</div>
      @endif

      @if (!$cartItems)
        <div class="cart-empty-page">
          <p>Your cart is empty.</p>
          <a href="{{ url('shop') }}" class="btn">Continue shopping</a>
        </div>
      @else
        <section aria-label="Cart items">
          @foreach ($cartItems as $item)
            <article class="cart-row">
              <a class="cart-media" href="{{ url('product') }}?slug={{ urlencode((string) $item['slug']) }}" aria-label="View {{ $item['name'] }}">
                <img src="{{ $item['thumbnail'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
              </a>

              <div>
                <h2 class="cart-name">{{ $item['name'] }}</h2>
                <p class="cart-price">{{ ddFormatMoney((float) $item['price']) }}</p>
                @if (($item['category_slug'] ?? 'fashion') === 'fashion')
                  <div class="cart-meta">Size {{ $item['size_name'] }}</div>
                @endif
              </div>

              <div class="cart-side">
                <span class="cart-qty">Qty {{ (int) $item['quantity'] }}</span>
                <form method="POST" action="" onsubmit="return confirm('Remove this item from cart?');">
                  @csrf
                  <input type="hidden" name="action" value="remove_item">
                  <input type="hidden" name="cart_item_id" value="{{ (int) $item['id'] }}">
                  <button type="submit" class="cart-remove">Remove</button>
                </form>
              </div>
            </article>
          @endforeach
        </section>

        <div class="cart-summary">
          <div class="cart-total">Total {{ ddFormatMoney($cartTotal) }}</div>
          <a href="{{ url('checkout') }}" class="btn btn--solid">Continue to checkout</a>
        </div>
      @endif
    </div>
  </main>
@endsection
