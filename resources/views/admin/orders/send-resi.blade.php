{{-- Kirim nomor resi ke pembeli (dulu admin/send-resi.php). --}}
@extends('layouts.admin', ['admin' => ['title' => 'Send Resi']])


@section('styles')
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body {
      font-family: Arial, Helvetica, sans-serif;
      background: #ffffff;
      color: #111;
    }
    a { color: inherit; text-decoration: none; }

    /* ── TOPBAR ───────────────────────────────────────── */
    .topbar {
      height: 74px;
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      padding: 0 22px;
      background: #ffffff;
      border-bottom: 1px solid #d8d5ce;
      position: sticky;
      top: 0;
      z-index: 20;
    }
    .topbar__left, .topbar__right {
      display: flex;
      align-items: center;
      gap: 18px;
    }
    .topbar__right { justify-content: flex-end; }
    .logo {
      width: 140px;
      justify-self: center;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .logo img { width: 100%; height: 36px; object-fit: contain; }
    .nav-link {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .6px;
    }

    /* ── WRAPPER ──────────────────────────────────────── */
    .wrap {
      max-width: 1440px;
      margin: 0 auto;
      border-left: 1px solid #d8d5ce;
      border-right: 1px solid #d8d5ce;
      min-height: calc(100vh - 74px);
    }

    /* ── HERO ─────────────────────────────────────────── */
    .hero {
      padding: 22px 20px;
      border-bottom: 1px solid #d8d5ce;
    }
    .eyebrow {
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .7px;
      margin-bottom: 14px;
    }
    .headline {
      margin: 0;
      font-size: 36px;
      line-height: 1.08;
      text-transform: uppercase;
      font-weight: 400;
    }
    .subcopy {
      margin: 14px 0 0;
      max-width: 560px;
      font-size: 14px;
      line-height: 1.7;
      color: #555;
    }
    .hero-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 22px; }

    /* ── ALERTS ───────────────────────────────────────── */
    .alert {
      padding: 14px 18px;
      margin: 0 20px 18px;
      background: #111;
      color: #fff;
      font-size: 12px;
      letter-spacing: .6px;
      text-transform: uppercase;
    }
    .alert.error {
      background: #faf9f5;
      color: #111;
      border: 1px solid #d8d5ce;
    }

    /* ── MAIN GRID ────────────────────────────────────── */
    .content {
      padding: 20px;
      display: grid;
      grid-template-columns: 360px 1fr;
      gap: 20px;
      align-items: start;
    }

    /* ── PANELS ───────────────────────────────────────── */
    .panel {
      border: 1px solid #d8d5ce;
      background: #faf9f5;
    }
    .panel-head {
      padding: 18px 20px;
      border-bottom: 1px solid #d8d5ce;
      text-transform: uppercase;
      letter-spacing: .7px;
      font-size: 13px;
      background: #faf9f5;
      display: flex;
      align-items: center;
      justify-content: space-between;
    }
    .panel-body { padding: 20px; background: #ffffff; }
    .panel-stack { display: grid; gap: 20px; }

    /* ── FORMS ────────────────────────────────────────── */
    .form-group { margin-bottom: 16px; }
    .form-label {
      display: block;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .6px;
      margin-bottom: 8px;
      color: #333;
    }
    .form-input,
    .form-select {
      width: 100%;
      min-height: 44px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      padding: 0 14px;
      outline: none;
      color: #111;
      font-family: inherit;
      font-size: 13px;
      transition: border-color .2s, background .2s;
    }
    .form-input:focus, .form-select:focus {
      border-color: #111;
      background: #fff;
    }
    .form-input[readonly] { color: #666; cursor: default; }
    .helper {
      margin-top: 8px;
      font-size: 12px;
      color: #666;
      line-height: 1.6;
    }

    /* ── BUTTONS ──────────────────────────────────────── */
    .btn, .btn-secondary {
      height: 48px;
      border: 1px solid #111;
      background: #111;
      color: #fff;
      padding: 0 18px;
      text-transform: uppercase;
      font-size: 12px;
      letter-spacing: .6px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 100%;
    }
    .btn:hover { background: #000; }
    .btn-secondary {
      background: #faf9f5;
      color: #111;
      border-color: #d8d5ce;
    }
    .btn-secondary:hover { background: #f4f2ec; }
    .btn-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .btn-link {
      height: 48px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      color: #111;
      padding: 0 18px;
      text-transform: uppercase;
      font-size: 12px;
      letter-spacing: .6px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .btn-link:hover { background: #f4f2ec; }

    /* ── INFO TABLE ───────────────────────────────────── */
    .info-table { width: 100%; border-collapse: collapse; }
    .info-table td {
      border: 1px solid #e8e6df;
      padding: 12px;
      vertical-align: top;
      font-size: 13px;
    }
    .info-key {
      width: 160px;
      background: #f4f2ec !important;
      font-size: 11px !important;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: #666;
    }

    /* ── ORDER LIST ───────────────────────────────────── */
    .order-list {
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      max-height: 280px;
      overflow: auto;
    }
    .order-item {
      padding: 12px 14px;
      border-bottom: 1px solid #e8e6df;
      font-size: 13px;
    }
    .order-item:last-child { border-bottom: 0; }
    .order-item strong { display: block; font-size: 13px; margin-bottom: 4px; }
    .order-meta { color: #666; line-height: 1.6; font-size: 12px; }

    /* ── EMAIL PREVIEW ────────────────────────────────── */
    .preview-box {
      border: 1px solid #d8d5ce;
      background: #fff;
      min-height: 380px;
      overflow: hidden;
    }
    .preview-toolbar {
      padding: 14px 18px;
      border-bottom: 1px solid #d8d5ce;
      background: #faf9f5;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .7px;
      color: #666;
    }
    .preview-placeholder {
      padding: 24px 18px;
      color: #888;
      font-size: 13px;
      line-height: 1.7;
    }

    /* ── RESPONSIVE ───────────────────────────────────── */
    @media (max-width: 1080px) {
      .content { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
      .topbar { padding: 0 16px; }
      .headline { font-size: 28px; }
      .btn-row { grid-template-columns: 1fr; }
    }
  </style>
@endsection

@section('topbar')
  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar__left">
      <a href="{{ url('admin/dashboard') }}" class="nav-link">Dashboard</a>
      <a href="{{ url('admin/dashboard-orders') }}" class="nav-link">Orders</a>
    </div>
    <a href="{{ url('admin/dashboard') }}" class="logo" aria-label="{{ config('passion.brand_name') }} Admin">
      <span class="brand"><span class="brand__name">{{ config('passion.brand_name') }}</span></span>
    </a>
    <div class="topbar__right">
      <span class="nav-link">Send Resi</span>
    </div>
  </header>
@endsection

@section('content')

  <!-- MAIN -->
  <main class="wrap">

    <!-- HERO -->
    <section class="hero">
      <div class="eyebrow">{{ config('passion.brand_name') }} Admin / Shipping</div>
      <h1 class="headline">Send Tracking Number</h1>
      <p class="subcopy">
        Cari order, pilih order, isi nomor resi, lalu cek preview email sebelum kirim lewat PHPMailer SMTP.
      </p>
      <div class="hero-actions">
        <a href="{{ url('admin/dashboard') }}" class="btn-link">← Back to Dashboard</a>
        <a href="{{ url('admin/dashboard-orders') }}" class="btn-link">Open Orders</a>
      </div>
    </section>

    <!-- ALERTS -->
    @if ($message !== '')
      <div class="alert">{!! $message !!}</div>
    @endif
    @if ($error !== '')
      <div class="alert error">{{ $error }}</div>
    @endif

    <!-- CONTENT GRID -->
    <div class="content">

      <!-- LEFT: FORM -->
      <section class="panel">
        <div class="panel-head">Search & Send</div>
        <div class="panel-body">

          <!-- Search -->
          <form method="GET" action="" style="margin-bottom:18px;">
            <div class="form-group">
              <label class="form-label" for="search">Search Order</label>
              <input type="text" name="search" id="search" class="form-input"
                     value="{{ $search }}"
                     placeholder="Order number / name / email / phone">
            </div>
            <button type="submit" class="btn-secondary">Search</button>
          </form>

          <!-- Main form -->
          <form method="POST" action="">
            @csrf
            <input type="hidden" name="search" value="{{ $search }}">

            <div class="form-group">
              <label class="form-label" for="selected_order">Select Order</label>
              <select name="selected_order" id="selected_order" class="form-select"
                      onchange="this.form.submit()" required>
                <option value="">— Choose Order —</option>
                @foreach ($orderList as $row)
                  <option value="{{ (string) $row['order_number'] }}"
                    {{ $selectedOrderNumber === (string) $row['order_number'] ? 'selected' : '' }}>
                    {{ (string) $row['order_number'] }} — {{ (string) $row['full_name'] }} — {{ (string) $row['email'] }}
                  </option>
                @endforeach
              </select>
              <div class="helper">Menampilkan maksimal 100 order dengan status <strong>paid</strong>.</div>
            </div>

            @if ($order)
              <div class="form-group">
                <label class="form-label">Customer Name</label>
                <input type="text" class="form-input" value="{{ (string) $order['full_name'] }}" readonly>
              </div>

              <div class="form-group">
                <label class="form-label">Customer Email</label>
                <input type="text" class="form-input" value="{{ (string) $order['email'] }}" readonly>
              </div>

              <div class="form-group">
                <label class="form-label">Courier</label>
                <input type="text" name="custom_courier" class="form-input"
                       value="{{ $customCourierInput !== '' ? $customCourierInput : (string) ($order['courier_code'] ?? '') }}"
                       placeholder="JNE / J&T / SiCepat / etc">
              </div>

              <div class="form-group">
                <label class="form-label">Service</label>
                <input type="text" name="custom_service" class="form-input"
                       value="{{ $customServiceInput !== '' ? $customServiceInput : (string) ($order['courier_service'] ?? '') }}"
                       placeholder="REG / YES / etc">
              </div>

              <div class="form-group">
                <label class="form-label">Tracking Number / Resi</label>
                <input type="text" name="tracking_number" class="form-input"
                       value="{{ $trackingNumberInput }}"
                       placeholder="Enter tracking number here" required>
              </div>

              <div class="btn-row">
                <button type="submit" class="btn-secondary">Refresh Preview</button>
                <button type="submit" name="send_tracking" value="1" class="btn">Send Email</button>
              </div>
            @else
              <p style="font-size:13px;color:#888;margin-top:4px;">Pilih order dulu untuk menampilkan detail dan preview email.</p>
            @endif
          </form>

          <div class="helper" style="margin-top:16px;">
            SMTP diambil dari konfigurasi di bagian atas file ini.
          </div>
        </div>
      </section>

      <!-- RIGHT: INFO + LIST + PREVIEW -->
      <div class="panel-stack">

        <!-- Order Information -->
        <section class="panel">
          <div class="panel-head">Order Information</div>
          <div class="panel-body" style="padding:0;">
            @if (!$order)
              <div style="padding:18px 20px;font-size:13px;color:#888;">Order detail will appear here after you select one.</div>
            @else
              <table class="info-table">
                <tr><td class="info-key">Order Number</td><td>{{ (string) $order['order_number'] }}</td></tr>
                <tr><td class="info-key">Customer</td><td>{{ (string) $order['full_name'] }}</td></tr>
                <tr><td class="info-key">Email</td><td>{{ (string) $order['email'] }}</td></tr>
                <tr><td class="info-key">Phone</td><td>{{ (string) $order['phone'] }}</td></tr>
                <tr><td class="info-key">Courier</td><td>{{ $previewCourier }} / {{ $previewService }}</td></tr>
                <tr><td class="info-key">Payment</td><td>{{ (string) $order['payment_status'] }}</td></tr>
                <tr><td class="info-key">Fulfillment</td><td>{{ (string) $order['fulfillment_status'] }}</td></tr>
                <tr><td class="info-key">Grand Total</td><td>{{ ddFormatMoney((float) $order['grand_total'], (string) $order['currency']) }}</td></tr>
                <tr>
                  <td class="info-key">Address</td>
                  <td>
                    {{ (string) $order['address_line_1'] }}<br>
                    {{ (string) $order['address_line_2'] }}<br>
                    {{ (string) $order['city'] }}, {{ (string) $order['state'] }} {{ (string) $order['postal_code'] }}<br>
                    {{ (string) $order['country_name'] }}
                  </td>
                </tr>
                <tr><td class="info-key">Created At</td><td>{{ (string) $order['created_at'] }}</td></tr>
              </table>
            @endif
          </div>
        </section>

        <!-- Matching Orders -->
        <section class="panel">
          <div class="panel-head">Matching Orders</div>
          <div class="panel-body">
            @if (!$orderList)
              <p style="font-size:13px;color:#888;">No orders found.</p>
            @else
              <div class="order-list">
                @foreach ($orderList as $row)
                  <div class="order-item">
                    <strong>{{ (string) $row['order_number'] }}</strong>
                    <div class="order-meta">
                      {{ (string) $row['full_name'] }} — {{ (string) $row['email'] }}<br>
                      {{ ddFormatMoney((float) $row['grand_total'], (string) $row['currency']) }}<br>
                      Payment: {{ (string) $row['payment_status'] }} | Fulfillment: {{ (string) ($row['fulfillment_status'] ?? '-') }}
                    </div>
                  </div>
                @endforeach
              </div>
            @endif
          </div>
        </section>

        <!-- Email Preview -->
        <section class="panel">
          <div class="panel-head">Email Preview</div>
          <div class="panel-body" style="padding:0;">
            <div class="preview-box">
              <div class="preview-toolbar">Live Preview</div>
              @if ($emailPreviewHtml === '')
                <div class="preview-placeholder">
                  Pilih order dan isi nomor resi untuk menampilkan preview email di sini.
                </div>
              @else
                {!! $emailPreviewHtml !!}
              @endif
            </div>
          </div>
        </section>

      </div><!-- end panel-stack -->
    </div><!-- end content -->
  </main>

@endsection
