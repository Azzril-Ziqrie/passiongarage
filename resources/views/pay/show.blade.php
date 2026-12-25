@php
    use App\Support\Brand;
    $paid = $payment['status'] === 'paid';
    $paxel = \App\Support\ShippingCarriers::isLocal($payment['shipping_method']);
    $isUsd = ! $paxel;
    $total = $paxel
        ? 'Rp ' . number_format((float) $payment['amount_idr'], 0, ',', '.')
        : '$' . number_format((float) $payment['amount_usd'], 2);
    $carrier = \App\Support\ShippingCarriers::label($payment['shipping_method']);
    $issued = $payment['created_at'] ? date('d M Y', strtotime((string) $payment['created_at'])) : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="color-scheme" content="light dark">
  <title>Invoice {{ $payment['reference'] }} — {{ Brand::NAME }}</title>
  <style>
    :root {
      --bg: #f5f5f7; --card: #fff; --ink: #1d1d1f; --muted: #6e6e73; --line: rgba(0,0,0,.08);
      --accent: #0071e3; --ok: #1d8a3e; --bad: #d70015; --chrome: rgba(245,245,247,.72);
    }
    @media (prefers-color-scheme: dark) {
      :root { --bg: #000; --card: #1c1c1e; --ink: #f5f5f7; --muted: #98989d; --line: rgba(255,255,255,.12); --chrome: rgba(0,0,0,.6); --accent: #2997ff; --ok: #30d158; --bad: #ff453a; }
    }
    * { box-sizing: border-box; }
    html { -webkit-text-size-adjust: 100%; }
    body { margin: 0; font: 400 1rem/1.5 -apple-system, BlinkMacSystemFont, "SF Pro Text", system-ui, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--ink); -webkit-font-smoothing: antialiased; }
    .bar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; justify-content: space-between; padding: .75rem 1.25rem; background: var(--chrome); backdrop-filter: blur(20px) saturate(180%); -webkit-backdrop-filter: blur(20px) saturate(180%); border-bottom: .5px solid var(--line); }
    .bar img { height: 19px; display: block; }
    @media (prefers-color-scheme: dark) { .bar img { filter: invert(1); } }
    .bar a { color: var(--accent); font-size: .875rem; text-decoration: none; }
    main { max-width: 34rem; margin: 0 auto; padding: 2.5rem 1.25rem 4rem; }
    .eyebrow { margin: 0 0 .5rem; font-size: .8125rem; font-weight: 600; letter-spacing: .02em; color: var(--muted); text-transform: uppercase; }
    h1 { margin: 0; font-size: clamp(2.5rem, 9vw, 3.5rem); line-height: 1.05; letter-spacing: -.03em; font-weight: 700; font-variant-numeric: tabular-nums; }
    .for { margin: .75rem 0 0; font-size: 1.1875rem; line-height: 1.35; letter-spacing: -.01em; }
    .status { display: inline-flex; align-items: center; gap: .4rem; margin-top: 1rem; padding: .25rem .7rem; border-radius: 999px; font-size: .8125rem; font-weight: 600; background: color-mix(in srgb, var(--muted) 14%, transparent); color: var(--muted); }
    .status.paid { background: color-mix(in srgb, var(--ok) 16%, transparent); color: var(--ok); }
    .card { margin-top: 2rem; background: var(--card); border-radius: 1.25rem; padding: .5rem 1.25rem; box-shadow: 0 1px 2px rgba(0,0,0,.04), 0 8px 24px rgba(0,0,0,.04); }
    .row { display: flex; justify-content: space-between; gap: 1rem; padding: .9rem 0; border-bottom: .5px solid var(--line); font-size: .9375rem; }
    .row:last-child { border-bottom: 0; }
    .row span:first-child { color: var(--muted); }
    .row span:last-child { text-align: right; font-variant-numeric: tabular-nums; word-break: break-word; }
    .pay { margin-top: 1.5rem; }
    .btn { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 3.25rem; border: 0; border-radius: .875rem; background: var(--accent); color: #fff; font: 600 1.0625rem/1 inherit; font-family: inherit; letter-spacing: -.01em; cursor: pointer; transition: transform 100ms ease-out, opacity 100ms ease-out; touch-action: manipulation; }
    .btn:active { transform: scale(.97); opacity: .9; }
    .btn.ghost { background: transparent; color: var(--accent); margin-top: .5rem; }
    .note { margin: .75rem 0 0; font-size: .8125rem; color: var(--muted); text-align: center; }
    .alert { margin-top: 1.5rem; padding: .85rem 1rem; border-radius: .875rem; font-size: .9375rem; background: color-mix(in srgb, var(--bad) 12%, transparent); color: var(--bad); }
    .ok { margin-top: 1.5rem; padding: 1.25rem; border-radius: 1.25rem; text-align: center; background: color-mix(in srgb, var(--ok) 12%, transparent); color: var(--ok); font-weight: 600; font-size: 1.0625rem; letter-spacing: -.01em; }
    #paypal-button-container { min-height: 3.25rem; }
    #paypal-status { margin-top: .5rem; font-size: .875rem; color: var(--bad); text-align: center; }
    @media (prefers-reduced-motion: reduce) { .btn { transition: opacity 150ms ease; } .btn:active { transform: none; } }
    @media (prefers-reduced-transparency: reduce) { .bar { background: var(--bg); backdrop-filter: none; -webkit-backdrop-filter: none; } }
    @media print {
      body { background: #fff; color: #000; } .bar a, .pay, .no-print { display: none !important; }
      .bar { position: static; background: none; backdrop-filter: none; } .card { box-shadow: none; border: 1px solid #ddd; }
      .bar img { filter: none; }
    }
  </style>
</head>
<body>
  <header class="bar">
    <img src="{{ asset(Brand::LOGO) }}" alt="{{ Brand::NAME }}">
    <a href="#" class="no-print" onclick="window.print();return false;">Save as PDF</a>
  </header>

  <main>
    <p class="eyebrow">Invoice · {{ $payment['reference'] }}</p>
    <h1>{{ $total }}</h1>
    <p class="for">{{ $payment['title'] }}</p>
    <span class="status {{ $paid ? 'paid' : '' }}">{{ $paid ? 'Paid' : 'Awaiting payment' }}</span>

    <section class="card" aria-label="Invoice details">
      <div class="row"><span>Shipping</span><span>{{ $carrier }}</span></div>
      @if (!empty($payment['notes']))<div class="row"><span>Details</span><span style="white-space:pre-line">{{ $payment['notes'] }}</span></div>@endif
      @if ($payment['payer_name'])<div class="row"><span>Billed to</span><span>{{ $payment['payer_name'] }}</span></div>@endif
      @if ($payment['payer_email'])<div class="row"><span>Email</span><span>{{ $payment['payer_email'] }}</span></div>@endif
      @if ($issued !== '')<div class="row"><span>Issued</span><span>{{ $issued }}</span></div>@endif
      @if ($isUsd && $payment['source_currency'] !== 'USD')
        <div class="row"><span>Original amount</span><span>{{ $payment['source_currency'] }} {{ number_format((float) $payment['source_amount'], 2) }}</span></div>
      @endif
      @if ($paxel && $payment['source_currency'] !== 'IDR')
        <div class="row"><span>Original amount</span><span>{{ $payment['source_currency'] }} {{ number_format((float) $payment['source_amount'], 2) }}</span></div>
      @endif
      <div class="row"><span>Total</span><span><strong>{{ $total }}</strong>{{ $isUsd ? ' USD' : '' }}</span></div>
      @if ($paid && $payment['paid_at'])<div class="row"><span>Paid on</span><span>{{ date('d M Y, H:i', strtotime((string) $payment['paid_at'])) }}</span></div>@endif
    </section>

    @if ($error !== '')<div class="alert" role="alert">{{ $error }}</div>@endif
    @if ($expired)<div class="alert" role="alert">The previous payment session expired. Please try again.</div>@endif

    @if ($paid)
      <div class="ok">Payment received. Thank you!</div>
    @elseif ($paxel)
      <section class="pay">
        @if ($deliveryDate ?? null)<p class="note">Scheduled delivery date: <strong>{{ date('d F Y', strtotime($deliveryDate)) }}</strong></p>@endif
        <form method="POST" action="{{ url('pay/' . $payment['reference'] . '/kasera') }}">
          @csrf
          <button type="submit" class="btn">Pay {{ $total }}</button>
        </form>
        <p class="note">QRIS, virtual account and e-wallet via Kasera Pay.</p>
      </section>
    @else
      <section class="pay">
        <div id="paypal-button-container"></div>
        <div id="paypal-status" role="status"></div>
        <p class="note">Charged in USD through PayPal. You can pay with a card without a PayPal account.</p>
      </section>
    @endif
  </main>

  @if (! $paid && ! $paxel)
    <script src="https://www.paypal.com/sdk/js?client-id={{ config('passion.paypal.client_id') }}&components=buttons&currency=USD&intent=capture"></script>
    <script>
      (function () {
        var base = {!! json_encode(url('pay/' . $payment['reference'])) !!};
        var csrf = document.querySelector('meta[name="csrf-token"]').content;
        var box = document.getElementById('paypal-button-container'), status = document.getElementById('paypal-status');
        var fail = function (m) { status.textContent = m; };
        if (!window.paypal) { box.textContent = 'PayPal could not be loaded. Please refresh the page.'; return; }
        var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf };
        paypal.Buttons({
          createOrder: function () {
            return fetch(base + '/paypal-create', { method: 'POST', headers: headers })
              .then(function (r) { return r.json(); })
              .then(function (d) { if (!d.id) throw new Error(d.error || 'Could not start PayPal payment.'); return d.id; });
          },
          onApprove: function (data) {
            return fetch(base + '/paypal-capture', { method: 'POST', headers: headers, body: JSON.stringify({ paypal_order_id: data.orderID }) })
              .then(function (r) { return r.json(); })
              .then(function (d) { if (d.status === 'COMPLETED') window.location.reload(); else fail(d.error || 'Payment could not be completed.'); });
          },
          onError: function (e) { fail((e && e.message) || 'PayPal error. Please try again.'); }
        }).render('#paypal-button-container');
      })();
    </script>
  @endif
</body>
</html>
