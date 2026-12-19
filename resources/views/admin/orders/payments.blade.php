{{-- Pembayaran manual via PayPal (dulu admin/payments.php). --}}
@extends('layouts.admin', ['admin' => ['title' => 'Invoices & payment links']])


@section('styles')
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: Arial, Helvetica, sans-serif; background: #efefef; color: #111; }
    a { color: inherit; text-decoration: none; }
    .topbar { height: 74px; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; padding: 0 22px; background: #efefef; border-bottom: 1px solid #bdbdbd; }
    .topbar__left, .topbar__right { display: flex; align-items: center; gap: 18px; }
    .topbar__right { justify-content: flex-end; }
    .nav-link { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; }
    .wrap { max-width: 1000px; margin: 0 auto; border-left: 1px solid #bdbdbd; border-right: 1px solid #bdbdbd; min-height: calc(100vh - 74px); background: #efefef; }
    .head { padding: 20px; border-bottom: 1px solid #bdbdbd; }
    .title { margin: 0 0 8px; font-size: 30px; text-transform: uppercase; font-weight: 400; }
    .sub { margin: 0; color: #555; line-height: 1.7; font-size: 14px; }
    .notice { margin: 20px; padding: 14px 16px; border: 1px solid #bdbdbd; background: #f8f8f8; font-size: 13px; }
    .notice.success { border-color: #1d8a4a; color: #1d8a4a; }
    .notice.error { border-color: #d70015; color: #d70015; }
    .panel { padding: 20px; }
    .box { border: 1px solid #bdbdbd; background: #f8f8f8; padding: 20px; margin-bottom: 20px; overflow-x: auto; }
    .box h2 { margin: 0 0 16px; font-size: 16px; text-transform: uppercase; font-weight: 400; letter-spacing: .6px; }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 16px; }
    .field { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; }
    .field small { color: #666; font-size: 12px; line-height: 1.5; }
    label { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; }
    input, select, textarea { width: 100%; min-height: 48px; border: 1px solid #bdbdbd; background: #fff; padding: 12px 14px; outline: none; font: inherit; color: #111; }
    textarea { resize: vertical; }
    .btn, .btn-secondary { min-height: 40px; padding: 0 16px; border: 1px solid #111; background: #111; color: #fff; text-transform: uppercase; font-size: 12px; letter-spacing: .6px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-family: inherit; }
    .btn-secondary { background: transparent; color: #111; border-color: #999; }
    .preview { padding: 14px 16px; border: 1px dashed #999; background: #fff; margin-bottom: 16px; font-size: 14px; line-height: 1.7; }
    .preview strong { font-size: 22px; }
    .total { font-size: 34px; margin: 0 0 4px; }
    .muted { color: #555; font-size: 13px; line-height: 1.6; margin: 0 0 16px; }
    #paypal-button-container { max-width: 440px; margin-top: 8px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #ddd; vertical-align: middle; }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: .6px; color: #555; }
    td.ref { font-family: ui-monospace, Menlo, Consolas, monospace; font-weight: 700; }
    .badge { display: inline-block; padding: 3px 8px; border: 1px solid #999; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; }
    .badge.paid { border-color: #1d8a4a; color: #1d8a4a; }
    .badge.failed { border-color: #d70015; color: #d70015; }
    .badge.pending { border-color: #b25e00; color: #b25e00; }
    @media (max-width: 640px) { .grid { grid-template-columns: 1fr; } }
  </style>
<script>
  (function () {
    var b = document.getElementById('copyLink'), i = document.getElementById('payLink');
    if (!b || !i) return;
    b.addEventListener('click', function () {
      (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(function () { i.select(); document.execCommand('copy'); });
      b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1500);
    });
  })();
</script>
@endsection

@section('topbar')
  <header class="topbar">
    <div class="topbar__left"><a href="{{ url('admin/dashboard') }}" class="nav-link">Dashboard</a></div>
    <a href="{{ url('/') }}" class="nav-link">Storefront</a>
    <div class="topbar__right"><a href="{{ url('admin/dashboard-orders') }}" class="nav-link">Orders</a></div>
  </header>
@endsection

@section('content')

  <main class="wrap">
    <section class="head">
      <h1 class="title">Invoices &amp; payment links</h1>
      <p class="sub">Create an invoice with a payment link and send it to the customer. International (DHL) pays with PayPal in USD; domestic (Paxel) pays with Kasera in IDR.</p>
    </section>

    @if ($error !== '')<div class="notice error">{{ $error }}</div>@endif
    @if ($notice !== '')<div class="notice success">{{ $notice }}</div>@endif
    @if (!$hasLiveRates)
      <div class="notice">Live exchange rates are unavailable (no <code>EXCHANGERATE_API_KEY</code> set), so only USD and IDR (fallback rate) can be used.</div>
    @endif

    <section class="panel">
      @if ($current)
        <div class="box" id="payBox">
          @php $curPaxel = \App\Support\ShippingCarriers::isLocal($current['shipping_method'] ?? 'dhl'); $payLink = url('pay/' . $current['reference']); @endphp
          <h2>{{ $current['status'] === 'paid' ? 'Payment received' : 'Payment link · ' . (strtoupper($current['shipping_method'] ?? 'dhl') . ($curPaxel ? ' (Kasera, IDR)' : ' (PayPal, USD)')) }}</h2>
          @if ($curPaxel)
            <p class="total">Rp {{ number_format((float) $current['amount_idr'], 0, ',', '.') }}</p>
          @else
            <p class="total">${{ number_format((float) $current['amount_usd'], 2) }} <small style="font-size:14px">USD</small></p>
          @endif
          @if ($current['status'] !== 'paid')
            <div class="field">
              <label for="payLink">Send this link to the customer</label>
              <div style="display:flex;gap:8px">
                <input type="text" id="payLink" readonly value="{{ $payLink }}" onclick="this.select()">
                <button type="button" class="btn-secondary" id="copyLink" style="flex:none">Copy</button>
              </div>
            </div>
            <p style="margin:0 0 12px"><a class="btn" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Send via WhatsApp</a></p>
            <form method="POST" action="{{ url('admin/payments/send-link') }}" style="margin:0 0 16px">
              @csrf
              <input type="hidden" name="reference" value="{{ $current['reference'] }}">
              <button type="submit" class="btn-secondary" {{ $current['payer_email'] ? '' : 'disabled' }}>{{ $current['payer_email'] ? 'Email link to ' . $current['payer_email'] : 'Add a payer email to send by email' }}</button>
              @if (!empty($current['link_sent_at']))<span class="muted"> Sent {{ date('d M H:i', strtotime((string) $current['link_sent_at'])) }}</span>@endif
            </form>
            <p style="margin:0 0 16px"><a class="btn-secondary" href="{{ $payLink }}" target="_blank" rel="noopener">Open invoice page</a></p>
          @endif
          <p class="muted">
            {{ $current['title'] }} · {{ $current['reference'] }}
            @if (!empty($current['notes']))<br>{!! nl2br(e($current['notes'])) !!}@endif
            @if ($current['source_currency'] !== 'USD')
              <br>{{ $current['source_currency'] }} {{ number_format((float) $current['source_amount'], 2) }}
              @ 1 USD = {{ rtrim(rtrim(number_format((float) $current['exchange_rate'], 6, '.', ''), '0'), '.') }} {{ $current['source_currency'] }}
            @endif
          </p>
          @if ($payable && !$curPaxel)
            <div id="paypal-button-container"></div>
            <div id="paypal-status" class="muted" style="color:#d70015"></div>
          @elseif ($current['status'] === 'paid')
            <div class="notice success" style="margin:0">Paid{{ $current['paid_at'] ? ' on ' . date('d M Y H:i', strtotime((string) $current['paid_at'])) : '' }}.</div>
          @else
            <div class="notice" style="margin:0">Waiting for the customer to pay.</div>
          @endif
          <p style="margin:16px 0 0"><a class="btn-secondary" href="{{ url('admin/payments') }}">New payment</a></p>
        </div>
      @else
        <form method="POST" action="{{ url('admin/payments') }}" class="box" id="payForm">
          <h2>New invoice</h2>
          @csrf
          <div class="field">
            <label for="title">For</label>
            <input type="text" id="title" name="title" maxlength="190" required
                   value="{{ $form['title'] ?? '' }}" placeholder="e.g. Event booth fee, Photographer deposit">
          </div>
          <div class="field">
            <label for="shipping">Shipping</label>
            <select id="shipping" name="shipping">
              <option value="dhl" {{ ($form['shipping'] ?? 'dhl') === 'dhl' ? 'selected' : '' }}>DHL — international (PayPal, charged in USD)</option>
              <option value="pos" {{ ($form['shipping'] ?? '') === 'pos' ? 'selected' : '' }}>POS Indonesia — international (PayPal, charged in USD)</option>
              <option value="paxel" {{ ($form['shipping'] ?? '') === 'paxel' ? 'selected' : '' }}>Paxel — domestic (Kasera, charged in IDR)</option>
            </select>
          </div>
          <div class="grid">
            <div class="field">
              <label for="amount">Amount</label>
              <input type="number" id="amount" name="amount" step="0.01" min="0.01" required inputmode="decimal"
                     value="{{ $form['amount'] ?? '' }}" placeholder="0.00">
            </div>
            <div class="field">
              <label for="currency">Currency</label>
              <select id="currency" name="currency">
                @foreach (array_keys($rates) as $code)
                  <option value="{{ $code }}" {{ $formCurrency === $code ? 'selected' : '' }}>{{ $code }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="field">
            <label for="notes">Details (optional)</label>
            <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Destination, weight, notes for the customer">{{ $form['notes'] ?? '' }}</textarea>
          </div>
          <div class="grid">
            <div class="field">
              <label for="payer_name">Name (optional)</label>
              <input type="text" id="payer_name" name="payer_name" maxlength="150" autocomplete="name"
                     value="{{ $form['payer_name'] ?? '' }}">
            </div>
            <div class="field">
              <label for="payer_phone">Phone (optional)</label>
              <input type="tel" id="payer_phone" name="payer_phone" maxlength="50" autocomplete="tel"
                     value="{{ $form['payer_phone'] ?? '' }}">
            </div>
          </div>
          <div class="field">
            <label for="payer_email">Email (optional)</label>
            <input type="email" id="payer_email" name="payer_email" maxlength="150" autocomplete="email"
                   value="{{ $form['payer_email'] ?? '' }}">
          </div>
          <div class="preview" id="preview">You will pay <strong>$0.00</strong> USD</div>
          <button type="submit" class="btn">Create payment link</button>
        </form>
      @endif

      <div class="box">
        <h2>Recent invoices</h2>
        @if (!$history)
          <p class="sub">No payments yet.</p>
        @else
          <table>
            <thead><tr><th>Ref</th><th>For</th><th>Payer</th><th>Original</th><th>USD</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
              @foreach ($history as $h)
                <tr>
                  <td class="ref">{{ $h['reference'] }}</td>
                  <td>{{ $h['title'] }}</td>
                  <td>{{ implode(' · ', array_filter([$h['payer_name'], $h['payer_email'], $h['payer_phone']])) ?: '—' }}</td>
                  <td>{{ $h['source_currency'] === 'USD' ? '—' : $h['source_currency'] . ' ' . number_format((float) $h['source_amount'], 2) }}</td>
                  <td>${{ number_format((float) $h['amount_usd'], 2) }}</td>
                  <td><span class="badge {{ $h['status'] }}">{{ $h['status'] }}</span></td>
                  <td>{{ date('d M Y H:i', strtotime((string) ($h['paid_at'] ?: $h['created_at']))) }}</td>
                  <td>@if ($h['status'] !== 'paid')<a class="btn-secondary" href="{{ url('admin/payments') }}?pay={{ urlencode($h['reference']) }}">Link</a>@endif</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @endif
      </div>
    </section>
  </main>

@if (!$current)
  <script>
    // Pratinjau konversi. Nominal resmi tetap dihitung ulang di server saat dikirim.
    (function () {
      var LOCAL = {!! json_encode(array_keys(\App\Support\ShippingCarriers::LOCAL)) !!};
      var RATES = {!! json_encode($rates, JSON_HEX_TAG | JSON_HEX_AMP) !!};
      var amount = document.getElementById('amount'), cur = document.getElementById('currency'), out = document.getElementById('preview');
      var sync = function () {
        var a = parseFloat(amount.value), r = RATES[cur.value], c = cur.value;
        if (!isFinite(a) || a <= 0 || !r) { out.innerHTML = 'You will pay <strong>$0.00</strong> USD'; return; }
        var usd = Math.round(a / r * 100) / 100;
        var text = 'You will pay <strong>$' + usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '</strong> USD';
        if (c !== 'USD') text += '<br><small>' + a.toLocaleString('en-US') + ' ' + c + ' · 1 USD = ' + r + ' ' + c + ' (estimate)</small>';
        out.innerHTML = text;
      };
      var ship = document.getElementById('shipping'), btn = document.querySelector('#payForm button[type=submit]');
      var base = sync;
      sync = function () {
        base();
        if (ship && LOCAL.indexOf(ship.value) !== -1) {
          var a = parseFloat(amount.value), r = RATES[cur.value], idr = RATES['IDR'];
          if (isFinite(a) && a > 0 && r && idr) out.innerHTML = 'Customer pays <strong>Rp ' + Math.round(cur.value === 'IDR' ? a : a / r * idr).toLocaleString('id-ID') + '</strong> via Kasera';
        }
      };
      if (ship) ship.addEventListener('change', sync);
      amount.addEventListener('input', sync);
      cur.addEventListener('change', sync);
      sync();
    })();
  </script>
@elseif ($payable && !\App\Support\ShippingCarriers::isLocal($current['shipping_method'] ?? 'dhl'))
  <script src="https://www.paypal.com/sdk/js?client-id={{ config('passion.paypal.client_id') }}&components=buttons&currency=USD&intent=capture"></script>
  <script>
    (function () {
      var REF = {!! json_encode($current['reference']) !!}, CSRF = {!! json_encode($csrf) !!};
      var CREATE_URL = {!! json_encode(url('admin/payment-create-order')) !!}, CAPTURE_URL = {!! json_encode(url('admin/payment-capture')) !!};
      var box = document.getElementById('paypal-button-container'), status = document.getElementById('paypal-status');
      var fail = function (m) { status.textContent = m; };
      if (!window.paypal) { box.textContent = 'PayPal could not be loaded. Please refresh the page.'; return; }
      var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF };
      paypal.Buttons({
        createOrder: function () {
          return fetch(CREATE_URL + '?ref=' + encodeURIComponent(REF), { method: 'POST', headers: headers })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (!d.id) throw new Error(d.error || 'Could not start PayPal payment.'); return d.id; });
        },
        onApprove: function (data) {
          return fetch(CAPTURE_URL, { method: 'POST', headers: headers, body: JSON.stringify({ reference: REF, paypal_order_id: data.orderID }) })
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (d.status === 'COMPLETED') window.location.reload();
              else fail(d.error || 'Payment could not be completed.');
            });
        },
        onError: function (e) { fail((e && e.message) || 'PayPal error. Please try again.'); }
      }).render('#paypal-button-container');
    })();
  </script>
@endif
@endsection
