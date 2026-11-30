{{-- /admin/dashboard-free-shipping (dulu admin/dashboard-free-shipping.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Free Shipping',
    'label' => 'Free shipping',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Free Shipping</h1>
        <p class="subcopy">
          Turn on free shipping for every order, or only for orders above a minimum amount.
          Checkout drops the shipping cost to $0 when an order qualifies, and the Shipping &amp; Returns page shows the offer.
        </p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>{{ $fs['enabled'] ? 'On' : 'Off' }}</strong><br>
          {{ $summary !== '' ? $summary : 'Customers pay the courier rate shown at checkout.' }}
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section">
      <div class="section-head"><span>Settings</span></div>
      <div class="section-body">
        <form method="POST" action="{{ url('admin/dashboard-free-shipping') }}" autocomplete="off">
          @csrf

          <div class="form-grid">
            <div class="form-group full form-row-check">
              <input type="checkbox" name="enabled" id="enabled" value="1" {{ $fs['enabled'] ? 'checked' : '' }}>
              <label for="enabled" style="margin:0;">Offer free shipping</label>
            </div>

            <div class="form-group">
              <label for="scope">Applies to</label>
              <select name="scope" id="scope" class="form-input">
                @foreach (\App\Support\FreeShippingRules::SCOPES as $value => $label)
                  <option value="{{ $value }}" {{ $fs['scope'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label for="min_subtotal">Minimum order (USD)</label>
              <input type="number" name="min_subtotal" id="min_subtotal" class="form-input" min="0" step="0.01"
                     value="{{ $fs['min_subtotal'] > 0 ? rtrim(rtrim(number_format($fs['min_subtotal'], 2, '.', ''), '0'), '.') : '' }}" placeholder="0">
              <p class="form-help">Item subtotal before shipping. Leave empty or 0 for free shipping on every order.</p>
            </div>
          </div>

          <div class="hero-actions"><button type="submit" class="btn">Save</button></div>
        </form>
      </div>
    </section>
  </main>
@endsection
