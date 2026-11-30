{{-- /admin/dashboard (dulu admin/dashboard.php). Sidebar, icon sprite & topbar dari layouts.admin. --}}
@extends('layouts.admin', ['admin' => [
    'title'         => 'Dashboard',
    'sidebar'       => true,
    'active'        => url('admin/dashboard'),
    'pendingOrders' => $totalPendingOrders,
    'css'           => ['analytics-panels.css'],
]])

@section('styles')
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: Arial, Helvetica, sans-serif; background: #fff; color: #111; }
    a { color: inherit; text-decoration: none; }

    /* ── TOPBAR ────────────────────────────────────────── */
    .topbar { height: 74px; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; padding: 0 22px; background: #fff; border-bottom: 1px solid #d8d5ce; position: sticky; top: 0; z-index: 20; }
    .topbar__left, .topbar__right { display: flex; align-items: center; gap: 18px; }
    .topbar__right { justify-content: flex-end; }
    .logo { justify-self: center; display: flex; align-items: center; }
    .nav-link { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; }

    /* ── PAGE ──────────────────────────────────────────── */
    .wrap { max-width: 1440px; margin: 0 auto; min-height: calc(100vh - 74px); }
    .block { margin-top: 28px; }
    .block-title { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin: 0 4px 12px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
    .block-title small { font-size: 13px; font-weight: 400; color: var(--muted); letter-spacing: 0; }

    .page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; flex-wrap: wrap; padding: 4px 4px 0; }
    .eyebrow { font-size: 12px; margin-bottom: 14px; }
    .headline { margin: 0; font-size: 36px; line-height: 1.08; }
    .subcopy { margin: 10px 0 0; max-width: 520px; font-size: 15px; }
    .head-actions { display: flex; gap: 10px; flex-wrap: wrap; }

    .btn, .btn-secondary { display: inline-flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; border: 0; font-family: inherit; }
    .count-pill { min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px; background: #fff; color: #1d1d1f; font-size: 12px; font-weight: 700; display: inline-grid; place-items: center; }

    /* ── KPIs ──────────────────────────────────────────── */
    .kpi-groups { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .kpi-group { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 18px; }
    .kpi-group h2 { margin: 2px 4px 14px; font-size: 13px; font-weight: 600; color: var(--muted); }
    .kpi-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .kpi { display: block; padding: 14px 14px 12px; border-radius: 12px; background: var(--surface-2); border: 1px solid var(--line); transition: transform .25s var(--spring), box-shadow .25s var(--spring), background .2s; }
    .kpi:hover { transform: translateY(-2px); background: #fff; box-shadow: var(--shadow); }
    .kpi:active { transform: scale(.97); transition-duration: .1s; }
    .kpi__label { font-size: 12px; color: var(--muted); margin-bottom: 10px; line-height: 1.25; min-height: 30px; }
    .kpi__value { font-size: 30px; font-weight: 700; letter-spacing: -.03em; line-height: 1; font-variant-numeric: tabular-nums; }
    .kpi--alert { background: #fff4e0; border-color: rgba(178, 94, 0, .25); }
    .kpi--alert .kpi__label { color: var(--amber); font-weight: 600; }
    .kpi--alert .kpi__value { color: var(--amber); }

    /* ── ANALYTICS ─────────────────────────────────────── */
    .an-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin: 0 4px 12px; }
    .an-head .block-title { margin: 0; }
    .an-range { display: flex; gap: 6px; flex-wrap: wrap; }
    .an-range a { padding: 7px 12px; border: 1px solid var(--line); border-radius: 999px; font-size: 12px; color: var(--muted); }
    .an-range a.active { background: #111; border-color: #111; color: #fff; }

    /* ── MANAGE GROUPS ─────────────────────────────────── */
    .groups { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 20px; align-items: start; }
    .group { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow); padding: 10px; }
    .group h2 { margin: 10px 12px 6px; font-size: 13px; font-weight: 600; color: var(--muted); }
    .tile { display: flex; align-items: center; gap: 14px; padding: 12px; border-radius: 12px; transition: background .2s var(--spring), transform .12s ease-out; }
    .tile:hover { background: rgba(0, 0, 0, .045); }
    .tile:active { transform: scale(.985); }
    .tile__icon { flex: none; width: 40px; height: 40px; border-radius: 11px; display: grid; place-items: center; background: #f0f0f3; color: #1d1d1f; }
    .tile__icon svg { width: 21px; height: 21px; }
    .tile__text { flex: 1; min-width: 0; }
    .tile__title { font-size: 15px; font-weight: 600; letter-spacing: -.012em; }
    .tile__desc { font-size: 13px; color: var(--muted); line-height: 1.4; margin-top: 1px; }
    .tile__go { flex: none; width: 16px; height: 16px; color: #aeaeb2; transition: transform .25s var(--spring); }
    .tile:hover .tile__go { transform: translateX(3px); color: var(--text); }
    .ic { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }

    /* ── ACTIVITY TABLES ───────────────────────────────── */
    .section-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .section--wide { grid-column: 1 / -1; }
    .section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .table-wrap { overflow: auto; }
    table { width: 100%; border-collapse: collapse; min-width: 520px; }
    th, td { text-align: left; vertical-align: middle; }
    .thumb-mini { width: 48px; height: 48px; object-fit: cover; background: #fff; }
    .status { display: inline-block; }
    .sub { color: var(--muted); font-size: 12px; }
    .empty { padding: 28px 12px !important; text-align: center !important; color: var(--muted); }
    td a:hover { text-decoration: underline; }

    /* ── CHANGE PASSWORD ───────────────────────────────── */
    .pw-form { max-width: 520px; display: grid; gap: 14px; }
    .pw-form label { display: block; margin-bottom: 8px; }
    .pw-form input[type=password], .pw-form input[type=text] { width: 100%; height: 44px; padding: 0 14px; font-family: inherit; }
    .pw-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .pw-hint { line-height: 1.6; }
    .pw-alert { margin-bottom: 16px; max-width: 520px; }
    details.pw-box > summary { cursor: pointer; list-style: none; padding: 18px 22px; display: flex; justify-content: space-between; }
    details.pw-box > summary::-webkit-details-marker { display: none; }
    details.pw-box > summary::after { content: '+'; font-size: 18px; color: var(--muted); }
    details.pw-box[open] > summary::after { content: '−'; }

    /* ── RESPONSIVE ────────────────────────────────────── */
    @media (max-width: 1180px) {
      .kpi-groups, .section-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
      .headline { font-size: 28px; }
      .kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .groups { grid-template-columns: 1fr; }
      .head-actions { width: 100%; }
      .head-actions .btn, .head-actions .btn-secondary { flex: 1; }
    }
  </style>
@endsection

@section('content')
  @php
      $paymentBadgeClass = static fn (string $status): string => match (strtolower(trim($status))) {
          'paid'                 => 'paid',
          'waiting_verification' => 'waiting',
          'failed'               => 'failed',
          default                => 'pending',
      };
  @endphp
  <main class="wrap">

    <!-- PAGE HEAD -->
    <section class="page-head">
      <div>
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Dashboard</h1>
        <p class="subcopy">
          @if ($totalPendingOrders > 0)
            {{ (int) $totalPendingOrders }} payment{{ $totalPendingOrders === 1 ? '' : 's' }} waiting for your review.
          @else
            You're all caught up — no payments waiting for review.
          @endif
        </p>
      </div>
      <div class="head-actions">
        <a href="{{ url('admin/dashboard-orders') }}" class="btn">
          Orders
          @if ($totalPendingOrders > 0)<span class="count-pill">{{ (int) $totalPendingOrders }}</span>@endif
        </a>
        <a href="{{ url('admin/dashboard-product') }}" class="btn-secondary">Add product</a>
        <a href="{{ url('/') }}" class="btn-secondary">View storefront</a>
      </div>
    </section>

    <!-- OVERVIEW -->
    <section class="block" aria-label="Overview">
      <div class="kpi-groups">
        <div class="kpi-group">
          <h2>Orders</h2>
          <div class="kpi-row">
            <a href="{{ url('admin/dashboard-orders') }}" class="kpi">
              <div class="kpi__label">Total orders</div>
              <div class="kpi__value">{{ $totalOrders }}</div>
            </a>
            <a href="{{ url('admin/dashboard-orders') }}" class="kpi{{ $totalPendingOrders > 0 ? ' kpi--alert' : '' }}">
              <div class="kpi__label">Waiting review</div>
              <div class="kpi__value">{{ $totalPendingOrders }}</div>
            </a>
            <a href="{{ url('admin/dashboard-orders') }}?status=paid" class="kpi">
              <div class="kpi__label">Approved</div>
              <div class="kpi__value">{{ $totalApprovedOrders }}</div>
            </a>
            <a href="{{ url('admin/dashboard-orders') }}" class="kpi">
              <div class="kpi__label">Rejected payments</div>
              <div class="kpi__value">{{ $totalRejectedOrders }}</div>
            </a>
          </div>
        </div>
        <div class="kpi-group">
          <h2>Catalog</h2>
          <div class="kpi-row">
            <a href="{{ url('admin/dashboard-product') }}" class="kpi">
              <div class="kpi__label">Total products</div>
              <div class="kpi__value">{{ $totalProducts }}</div>
            </a>
            <a href="{{ url('admin/dashboard-product') }}" class="kpi">
              <div class="kpi__label">Active</div>
              <div class="kpi__value">{{ $totalActiveProducts }}</div>
            </a>
            <a href="{{ url('admin/dashboard-product') }}" class="kpi">
              <div class="kpi__label">Drafts</div>
              <div class="kpi__value">{{ $totalDraftProducts }}</div>
            </a>
            <a href="{{ url('admin/dashboard-product') }}" class="kpi">
              <div class="kpi__label">Gallery images</div>
              <div class="kpi__value">{{ $totalImages }}</div>
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- SALES OVERVIEW -->
    <section class="block" aria-label="Sales overview">
      <div class="an-head">
        <h2 class="block-title">Sales overview <small>{{ $anRanges[$anDays] }}</small></h2>
        <nav class="an-range" aria-label="Date range">
          @foreach ($anRanges as $value => $label)
            <a href="{{ url('admin/dashboard') }}?days={{ $value }}" class="{{ $anDays === $value ? 'active' : '' }}">{{ $label }}</a>
          @endforeach
        </nav>
      </div>
      @include('admin.content.partials.sales-panels', ['sales' => $sales, 'days' => $anDays])
    </section>

    <!-- ANALYTICS -->
    <section class="block" aria-label="Analytics">
      <div class="an-head">
        <h2 class="block-title">Analytics <small>{{ (int) $report['visitors'] }} visitors · {{ (int) $report['pageviews'] }} page views</small></h2>
        <nav class="an-range" aria-label="Date range">
          @foreach ($anRanges as $value => $label)
            <a href="{{ url('admin/dashboard') }}?days={{ $value }}" class="{{ $anDays === $value ? 'active' : '' }}">{{ $label }}</a>
          @endforeach
        </nav>
      </div>
      @include('admin.content.partials.analytics-panels', ['report' => $report])
    </section>

    <!-- ACTIVITY -->
    <section class="block" aria-label="Recent activity">
      <h2 class="block-title">Recent activity</h2>
      <div class="section-grid">

        <!-- WAITING PAYMENT REVIEW -->
        <div class="section">
          <div class="section-head">
            <span>Waiting payment review</span>
            <a href="{{ url('admin/dashboard-orders') }}" class="mini-link">View all</a>
          </div>
          <div class="section-body">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Created</th>
                  </tr>
                </thead>
                <tbody>
                  @if (!$recentPendingOrders)
                    <tr><td colspan="5" class="empty">No pending payment review.</td></tr>
                  @else
                    @foreach ($recentPendingOrders as $order)
                      <tr>
                        <td>
                          <a href="{{ url('admin/order-detail') }}?id={{ (int) $order['id'] }}">
                            {{ $order['order_number'] }}
                          </a>
                        </td>
                        <td>
                          {{ $order['full_name'] }}<br>
                          <span class="sub">{{ $order['email'] }}</span>
                        </td>
                        <td>{{ ddFormatMoney((float) $order['grand_total'], (string) $order['currency']) }}</td>
                        <td>
                          <span class="status {{ $paymentBadgeClass((string) $order['payment_status']) }}">
                            {{ str_replace('_', ' ', (string) $order['payment_status']) }}
                          </span>
                        </td>
                        <td>{{ (string) $order['created_at'] }}</td>
                      </tr>
                    @endforeach
                  @endif
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- APPROVED ORDERS -->
        <div class="section">
          <div class="section-head">
            <span>Approved orders</span>
            <a href="{{ url('admin/dashboard-orders') }}?status=paid" class="mini-link">View all</a>
          </div>
          <div class="section-body">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Fulfillment</th>
                    <th>Approved</th>
                  </tr>
                </thead>
                <tbody>
                  @if (!$recentApprovedOrders)
                    <tr><td colspan="5" class="empty">No approved orders yet.</td></tr>
                  @else
                    @foreach ($recentApprovedOrders as $order)
                      <tr>
                        <td>
                          <a href="{{ url('admin/order-detail') }}?id={{ (int) $order['id'] }}">
                            {{ $order['order_number'] }}
                          </a>
                        </td>
                        <td>
                          {{ $order['full_name'] }}<br>
                          <span class="sub">{{ $order['email'] }}</span>
                        </td>
                        <td>{{ ddFormatMoney((float) $order['grand_total'], (string) $order['currency']) }}</td>
                        <td>
                          <span class="status">
                            {{ $order['fulfillment_status'] }}
                          </span>
                        </td>
                        <td>{{ (string) ($order['payment_verified_at'] ?: $order['created_at']) }}</td>
                      </tr>
                    @endforeach
                  @endif
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- LATEST PRODUCTS -->
        <div class="section section--wide">
          <div class="section-head">
            <span>Latest products</span>
            <a href="{{ url('admin/dashboard-product') }}" class="mini-link">Manage products</a>
          </div>
          <div class="section-body">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Thumb</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Status</th>
                    <th>Created</th>
                  </tr>
                </thead>
                <tbody>
                  @if (!$recentProducts)
                    <tr><td colspan="5" class="empty">No products yet.</td></tr>
                  @else
                    @foreach ($recentProducts as $item)
                      <tr>
                        <td><img class="thumb-mini" src="{{ asset((string) $item['thumbnail']) }}" alt="{{ $item['name'] }}"></td>
                        <td>{{ $item['name'] }}</td>
                        <td>{{ $item['slug'] }}</td>
                        <td>
                          <span class="status {{ (int) $item['is_active'] === 1 ? 'live' : '' }}">
                            {{ (int) $item['is_active'] === 1 ? 'Active' : 'Draft' }}
                          </span>
                        </td>
                        <td>{{ (string) $item['created_at'] }}</td>
                      </tr>
                    @endforeach
                  @endif
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>
    </section>

    <!-- CHANGE PASSWORD -->
    <section class="pw-section" id="change-password">
      <details class="pw-box" id="pwBox"@if ($pwOpen) open @endif>
        <summary>Change password</summary>
        <div class="section-body">
          @if ($pwMessage !== '')<div class="pw-alert" role="status">{{ $pwMessage }}</div>@endif
          @if ($pwError !== '')<div class="pw-alert error" role="alert">{{ $pwError }}</div>@endif
          <form method="POST" action="{{ url('admin/dashboard') }}#change-password" class="pw-form" autocomplete="off">
            @csrf
            <input type="hidden" name="change_password" value="1">
            <div>
              <label for="current_password">Current password</label>
              <input type="password" id="current_password" name="current_password" required>
            </div>
            <div>
              <label for="new_password">New password</label>
              <input type="password" id="new_password" name="new_password" minlength="10" maxlength="72" required>
            </div>
            <div>
              <label for="confirm_password">Confirm new password</label>
              <input type="password" id="confirm_password" name="confirm_password" minlength="10" maxlength="72" required>
            </div>
            <div class="pw-hint" id="pwHint">At least 10 characters. Use a long, unique password (or generate one below).</div>
            <div class="pw-actions">
              <button type="button" class="btn-secondary" id="pwGenerate">Generate strong password</button>
              <button type="submit" class="btn">Save new password</button>
            </div>
          </form>
        </div>
      </details>
    </section>
  </main>
@endsection

@section('scripts')
  <script>
    (function () {
      var box = document.getElementById('pwBox');
      var link = document.getElementById('openChangePassword');
      function openBox() { if (box) box.open = true; }
      if (location.hash === '#change-password') openBox();
      if (link) link.addEventListener('click', function () { openBox(); });

      var gen = document.getElementById('pwGenerate');
      if (gen) gen.addEventListener('click', function () {
        var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        var buf = new Uint32Array(16); crypto.getRandomValues(buf);
        var pw = ''; for (var i = 0; i < buf.length; i++) pw += chars[buf[i] % chars.length];
        var n = document.getElementById('new_password'), c = document.getElementById('confirm_password');
        n.type = 'text'; c.type = 'text'; n.value = pw; c.value = pw;
        document.getElementById('pwHint').textContent = 'Generated: ' + pw + '  — copy and store it now; it will not be shown again after you save.';
      });
    })();
  </script>
@endsection
