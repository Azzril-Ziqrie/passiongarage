{{-- Halaman keranjang pelanggan login (dulu cart.php). Data dari App\Actions\Shop\BuildCartPage. --}}
@extends('layouts.app', ['layout' => [
    'title'        => 'Cart',
    'noindex'      => true,
    'bodyClass'    => 'page-cart',
    'searchAction' => url('shop'),
]])

@section('head')
  <style>
    /* Satu kolom di tengah: judul → info ongkir → item → subtotal → checkout. */
    .cart-wrap { max-width: 760px; font-size: 13px; }
    .cart-wrap .page-title { text-align: center; margin-bottom: 12px; }
    .cart-note-ship { text-align: center; color: var(--ink-2); margin-bottom: 32px; }
    .cart-wrap .alert { margin-bottom: 20px; }
    .cart-wrap .btn { min-height: 50px; font-size: 13px; }
    .cart-empty-page { text-align: center; padding: 32px 0; color: var(--ink-2); font-size: 15px; }
    .cart-empty-page .btn { margin-top: 24px; min-width: 220px; }

    .cart-list { border-top: 1px solid var(--line); }
    .cart-row {
      display: grid;
      grid-template-columns: 112px minmax(0, 1fr) auto;
      gap: 4px 20px;
      padding: 24px 0;
      border-bottom: 1px solid var(--line);
    }
    .cart-media { display: block; aspect-ratio: 3 / 4; background: var(--tile); border-radius: var(--r-sm); overflow: hidden; }
    .cart-media img { width: 100%; height: 100%; object-fit: cover; }
    .cart-info { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; }
    .cart-name { font-size: 15px; font-weight: 500; line-height: 1.35; }
    .cart-meta { color: var(--ink-2); }
    .cart-info form { margin-top: auto; }
    .cart-remove {
      min-width: 44px; min-height: 44px; text-align: left;
      color: var(--ink-2); text-decoration: underline; text-underline-offset: 3px;
    }
    .cart-remove:hover { color: var(--ink); }
    .cart-line { font-size: 15px; font-weight: 500; text-align: right; }

    .cart-summary { margin-top: 28px; text-align: center; }
    .cart-total { display: flex; justify-content: space-between; align-items: baseline; font-size: 17px; font-weight: 500; }
    .cart-hint { margin: 8px 0 20px; text-align: left; color: var(--ink-2); }
    .cart-continue { display: inline-flex; align-items: center; min-height: 44px; margin-top: 8px; }

    @media (max-width: 560px) {
      .cart-row { grid-template-columns: 88px minmax(0, 1fr); column-gap: 14px; }
      .cart-media { grid-row: span 2; align-self: start; }
      .cart-line { grid-column: 2; text-align: left; }
    }
  </style>
@endsection

@section('content')
  <main class="page-main">
    <div class="page-wrap cart-wrap">
      <h1 class="page-title">Cart{{ $cartCount > 0 ? ' (' . (int) $cartCount . ')' : '' }}</h1>

      @if ($cartItems && $freeShippingNote !== '')
        <p class="cart-note-ship">{{ $freeShippingNote }}</p>
      @endif

      @if ($message !== '')
        <div class="alert alert--ok" role="status">{{ $message }}</div>
      @endif
      @if ($error !== '')
        <div class="alert alert--error" role="alert">{{ $error }}</div>
      @endif

      @if (!$cartItems)
        <div class="cart-empty-page">
          <p>Your cart is empty.</p>
          <a href="{{ url('shop') }}" class="btn btn--solid">Continue shopping</a>
        </div>
      @else
        <section class="cart-list" aria-label="Cart items">
          @foreach ($cartItems as $item)
            <article class="cart-row">
              <a class="cart-media" href="{{ url('product') }}?slug={{ urlencode((string) $item['slug']) }}" aria-label="View {{ $item['name'] }}">
                <img src="{{ $item['thumbnail'] }}" alt="{{ $item['name'] }}" loading="lazy" decoding="async">
              </a>

              <div class="cart-info">
                <h2 class="cart-name">{{ $item['name'] }}</h2>
                @if (($item['category_slug'] ?? 'fashion') === 'fashion')
                  <p class="cart-meta">Size {{ $item['size_name'] }}</p>
                @endif
                <p class="cart-meta">{{ ddFormatMoney((float) $item['price']) }} × {{ (int) $item['quantity'] }}</p>
                <form method="POST" action="" onsubmit="return confirm('Remove this item from cart?');">
                  @csrf
                  <input type="hidden" name="action" value="remove_item">
                  <input type="hidden" name="cart_item_id" value="{{ (int) $item['id'] }}">
                  <button type="submit" class="cart-remove" aria-label="Remove {{ $item['name'] }}">Remove</button>
                </form>
              </div>

              <p class="cart-line">{{ ddFormatMoney((float) $item['price'] * (int) $item['quantity']) }}</p>
            </article>
          @endforeach
        </section>

        <div class="cart-summary">
          <div class="cart-total"><span>Subtotal</span><span>{{ ddFormatMoney($cartTotal) }}</span></div>
          <p class="cart-hint">Shipping and discount codes are calculated at checkout.</p>
          <a href="{{ url('checkout') }}" class="btn btn--solid btn--block">Check out</a>
          <a href="{{ url('shop') }}" class="cart-continue link-u">Continue shopping</a>
        </div>
      @endif
    </div>
  </main>
@endsection
