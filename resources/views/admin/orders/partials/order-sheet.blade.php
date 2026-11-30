{{-- Isi lembar detail order, dimuat lewat /admin/dashboard-orders?fragment=ID (dulu renderOrderSheet()). --}}
@php($orderUrl = url('admin/order-detail') . '?id=' . (int) $order['id'])
<div class="s-banner s-banner--{{ $tone }}">
  <svg class="ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l3 3 5-6"/></svg>
  <span>{{ $stateLabel }}</span>
  <time>{{ \App\Actions\Admin\Orders\OrderPresenter::date($order['payment_verified_at'] ?: $order['updated_at']) }}</time>
</div>

<header class="s-head">
  <h2 class="s-number">{{ \App\Actions\Admin\Orders\OrderPresenter::number($order['id']) }}</h2>
  <div class="s-meta">
    <time>{{ \App\Actions\Admin\Orders\OrderPresenter::date($order['created_at']) }}</time>
    <span>{{ (int) $itemCount }} item{{ $itemCount === 1 ? '' : 's' }} · {{ ddFormatMoney((float) $order['grand_total'], $currency) }}</span>
  </div>
</header>
<p class="s-ref">{{ $order['order_number'] }}</p>

<ol class="s-items">
  @foreach ($items as $i => $item)
    <li>
      <span class="s-qty">{{ $i + 1 }}</span>
      <div class="s-item">
        <div class="s-item__text">
          <strong>{{ $item['product_name'] }}</strong>
          @if (trim((string) $item['size_name']) !== '')<small>{{ $item['size_name'] }}</small>@endif
          <div class="s-item__line">
            <span>{{ $item['product_slug'] }}{{ (int) $item['quantity'] > 1 ? ' × ' . (int) $item['quantity'] : '' }}</span>
            <span>{{ ddFormatMoney((float) $item['line_total'], $currency) }}</span>
          </div>
        </div>
        @if (!empty($item['thumbnail']))<img src="{{ asset($item['thumbnail']) }}" alt="" loading="lazy">@endif
      </div>
    </li>
  @endforeach
  @if (!$items)<li class="s-empty">No items recorded for this order.</li>@endif
</ol>

<section class="s-sec">
  <h3>Shipping info</h3>
  <a class="s-row s-row--link" href="{{ $orderUrl }}">
    <span>Customer</span><span class="s-val">{{ strtoupper((string) $order['full_name']) }}</span>
    <svg class="ic" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg>
  </a>
  <div class="s-row s-row--top">
    <span>Ships to</span>
    <address class="s-val s-val--blue">@foreach ($address as $line){{ $line }}<br>@endforeach</address>
  </div>
  <div class="s-row"><span>Phone number</span><span class="s-val">{{ $phone !== '' ? $phone : '—' }}</span></div>
  <div class="s-row"><span>Delivery option</span><span class="s-val">{{ $delivery !== '' ? $delivery : '—' }}</span></div>
  <div class="s-row"><span>Shipped via</span><span class="s-val">{{ $shipped && $delivery !== '' ? $delivery : '' }}</span></div>
</section>

<section class="s-sec">
  <h3>Payment</h3>
  <div class="s-row"><span>Status</span><span class="s-val">{{ str_replace('_', ' ', (string) $order['payment_status']) }}</span></div>
  @if ((float) $order['discount_amount'] > 0)
    <div class="s-row"><span>Discount{{ $order['promo_code'] ? ' (' . $order['promo_code'] . ')' : '' }}</span><span class="s-val">−{{ ddFormatMoney((float) $order['discount_amount'], $currency) }}</span></div>
  @endif
  <div class="s-row"><span>Shipping</span><span class="s-val">{{ ddFormatMoney((float) $order['shipping_cost'], $currency) }}</span></div>
  <div class="s-row"><span>Total</span><span class="s-val"><strong>{{ ddFormatMoney((float) $order['grand_total'], $currency) }}</strong></span></div>
  @if (!empty($order['payment_proof_path']))
    <a class="s-row s-row--link" href="{{ asset($order['payment_proof_path']) }}" target="_blank" rel="noopener"><span>Payment proof</span><span class="s-val s-val--blue">View</span><svg class="ic" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></a>
  @endif
  @if (!empty($order['invoice_path']))
    <a class="s-row s-row--link" href="{{ asset($order['invoice_path']) }}" target="_blank" rel="noopener"><span>Invoice</span><span class="s-val s-val--blue">Open</span><svg class="ic" viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></a>
  @endif
</section>

<div class="s-contact">
  <strong>Contact {{ $contactName }}</strong>
  <div class="s-contact__btns">
    <a href="mailto:{{ $order['email'] }}" aria-label="Email"><svg class="ic" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></a>
    @if ($phoneDigits !== '')
      <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener" aria-label="Message"><svg class="ic" viewBox="0 0 24 24"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/></svg></a>
      <a href="tel:{{ $phone }}" aria-label="Call"><svg class="ic" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></a>
    @endif
  </div>
</div>

<a class="s-manage" href="{{ $orderUrl }}">Approve, reject or ship this order</a>
