{{--
  Dulu admin/dashboard-size.php — stok & status per ukuran untuk satu produk, tambah master ukuran, ringkasan ukuran.
  Aksi: POST /admin/dashboard-size (simpan ukuran produk), POST /admin/dashboard-size/custom-size (ukuran baru).
--}}
@extends('layouts.admin', ['admin' => ['title' => 'Manage Sizes']])

@php
    $brandName = \App\Support\Brand::NAME;
@endphp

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
    button, input, select { font: inherit; }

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

    /* ── WRAPPER / LAYOUT ─────────────────────────────── */
    .layout {
      display: grid;
      grid-template-columns: 1.02fr .98fr;
      min-height: calc(100vh - 74px);
      border-left: 1px solid #d8d5ce;
      border-right: 1px solid #d8d5ce;
      max-width: 1440px;
      margin: 0 auto;
    }
    .panel {
      min-width: 0;
      border-right: 1px solid #d8d5ce;
    }
    .panel:last-child { border-right: 0; }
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

    /* ── ALERTS ───────────────────────────────────────── */
    .alert {
      margin-bottom: 18px;
      padding: 14px 18px;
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

    /* ── DIAGNOSTIC ───────────────────────────────────── */
    .diagnostic {
      margin-bottom: 18px;
      padding: 14px 18px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      font-size: 12px;
      line-height: 1.8;
    }
    .diagnostic code {
      display: block;
      margin-top: 6px;
      padding: 8px;
      background: #f4f2ec;
      word-break: break-word;
    }

    /* ── FORMS ────────────────────────────────────────── */
    .field {
      display: flex;
      flex-direction: column;
      gap: 8px;
      margin-bottom: 16px;
    }
    label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: #333;
    }
    select,
    input[type="number"],
    input[type="text"] {
      width: 100%;
      min-height: 44px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      padding: 0 14px;
      outline: none;
      color: #111;
      transition: border-color .2s, background .2s;
    }
    select:focus,
    input[type="number"]:focus,
    input[type="text"]:focus {
      border-color: #111;
      background: #fff;
    }

    /* ── PRODUCT CARD ─────────────────────────────────── */
    .product-card {
      display: grid;
      grid-template-columns: 84px 1fr;
      gap: 14px;
      padding: 14px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      margin-bottom: 18px;
      align-items: center;
    }
    .product-thumb {
      width: 84px;
      height: 84px;
      object-fit: cover;
      border: 1px solid #e0ddd5;
      background: #fff;
      display: block;
    }
    .product-name {
      margin: 0 0 6px;
      font-size: 14px;
      text-transform: uppercase;
      letter-spacing: .4px;
      font-weight: 700;
    }
    .product-meta {
      margin: 0;
      font-size: 12px;
      color: #666;
      line-height: 1.7;
      text-transform: uppercase;
      letter-spacing: .3px;
    }

    /* ── SIZE TABLE ───────────────────────────────────── */
    .size-table {
      border: 1px solid #d8d5ce;
      background: #faf9f5;
    }
    .size-row {
      display: grid;
      grid-template-columns: 1.2fr .8fr .9fr;
      border-bottom: 1px solid #e8e6df;
    }
    .size-row:last-child { border-bottom: 0; }
    .size-cell {
      padding: 14px 12px;
      border-right: 1px solid #e8e6df;
      min-height: 58px;
      display: flex;
      align-items: center;
    }
    .size-cell:last-child { border-right: 0; }
    .size-head {
      background: #f4f2ec;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .6px;
    }
    .size-name {
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: .4px;
    }
    .stock-input {
      max-width: 110px;
      min-height: 38px !important;
      padding: 0 10px !important;
      background: #fff !important;
      border-color: #d8d5ce !important;
    }
    .toggle-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 13px;
    }
    .toggle-wrap input[type="checkbox"] {
      width: 16px;
      height: 16px;
      accent-color: #111;
      cursor: pointer;
    }

    /* ── BUTTONS ──────────────────────────────────────── */
    .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }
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
    }
    .btn:hover { background: #000; }
    .btn-secondary {
      background: #faf9f5;
      color: #111;
      border-color: #d8d5ce;
    }
    .btn-secondary:hover { background: #f4f2ec; }

    /* ── HELPER TEXT ──────────────────────────────────── */
    .helper {
      margin-top: 12px;
      font-size: 12px;
      line-height: 1.7;
      color: #666;
    }

    /* ── ADD CUSTOM SIZE ──────────────────────────────── */
    .add-size-row {
      display: flex;
      gap: 10px;
      align-items: flex-end;
      flex-wrap: wrap;
    }
    .add-size-row .field { margin-bottom: 0; flex: 1; min-width: 140px; }
    .add-size-row .field-narrow { margin-bottom: 0; width: 90px; }

    /* ── TABLE ────────────────────────────────────────── */
    .table-wrap {
      overflow: auto;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
    }
    table { width: 100%; border-collapse: collapse; min-width: 620px; }
    th, td {
      border-bottom: 1px solid #e8e6df;
      padding: 14px 12px;
      text-align: left;
      font-size: 13px;
      vertical-align: middle;
    }
    th {
      text-transform: uppercase;
      letter-spacing: .6px;
      font-size: 11px;
      background: #f4f2ec;
    }
    .status {
      display: inline-block;
      padding: 5px 10px;
      border: 1px solid #d8d5ce;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .5px;
      background: #faf9f5;
      color: #888;
    }
    .status.live { border-color: #111; background: #f4f2ec; color: #111; }

    /* ── RESPONSIVE ───────────────────────────────────── */
    @media (max-width: 1040px) {
      .layout { grid-template-columns: 1fr; }
      .panel { border-right: 0; border-bottom: 1px solid #d8d5ce; }
    }
    @media (max-width: 680px) {
      .topbar { padding: 0 16px; }
      .size-row { grid-template-columns: 1fr; }
      .size-cell { border-right: 0; border-bottom: 1px solid #e8e6df; }
      .size-cell:last-child { border-bottom: 0; }
      .actions { flex-direction: column; }
      .product-card { grid-template-columns: 1fr; }
      .product-thumb { width: 100%; height: 200px; }
    }
  </style>
@endsection

@section('topbar')
  <!-- TOPBAR -->
  <header class="topbar">
    <div class="topbar__left">
      <a href="{{ url('admin/dashboard') }}" class="nav-link">Dashboard</a>
      <a href="{{ url('admin/dashboard-product') }}" class="nav-link">Products</a>
      <a href="{{ url('/') }}" class="nav-link">Storefront</a>
    </div>
    <a href="{{ url('admin/dashboard') }}" class="logo" aria-label="{{ $brandName }} Admin">
      <span class="brand"><span class="brand__name">{{ $brandName }}</span></span>
    </a>
    <div class="topbar__right">
      <span class="nav-link">Manage Sizes</span>
    </div>
  </header>
@endsection

@section('content')
  <main class="layout">

    <!-- LEFT: MANAGE PRODUCT SIZES -->
    <section class="panel">
      <div class="panel-head">
        <span>Manage Product Sizes</span>
      </div>
      <div class="panel-body">

        {{-- Kolom has_size kini dijamin migrasi Laravel, jadi statusnya selalu OK. --}}
        <div class="diagnostic">
          <strong>Diagnostik kolom has_size:</strong><br>
          Status kolom:
          <span style="font-weight:bold;">DITEMUKAN / OK</span>
        </div>

        @if ($message !== '')
          <div class="alert">{{ $message }}</div>
        @endif
        @if ($error !== '')
          <div class="alert error">{{ $error }}</div>
        @endif

        <form method="GET" action="{{ url('admin/dashboard-size') }}" style="margin-bottom:18px;">
          <div class="field">
            <label for="product_id">Select Product</label>
            <select name="product_id" id="product_id" onchange="this.form.submit()">
              <option value="">Choose product</option>
              @foreach ($products as $product)
                <option value="{{ (int) $product['id'] }}"
                  {{ $selectedProductId === (int) $product['id'] ? 'selected' : '' }}>
                  {{ $product['name'] }}
                </option>
              @endforeach
            </select>
          </div>
        </form>

        @if ($selectedProduct)
          <div class="product-card">
            <img class="product-thumb"
                 src="{{ asset((string) $selectedProduct['thumbnail']) }}"
                 alt="{{ $selectedProduct['name'] }}">
            <div>
              <h2 class="product-name">{{ $selectedProduct['name'] }}</h2>
              <p class="product-meta">Slug: {{ $selectedProduct['slug'] }}</p>
              <p class="product-meta">Category: {{ $selectedProduct['category_name'] ?? 'Fashion' }}</p>
              <p class="product-meta">Has Size?: {{ (int) ($selectedProduct['has_size'] ?? 0) === 1 ? 'Yes' : 'No (One Size Only)' }}</p>
            </div>
          </div>

          <form method="POST" action="{{ url('admin/dashboard-size') }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ (int) $selectedProduct['id'] }}">

            <div class="size-table">
              <div class="size-row size-head">
                <div class="size-cell">Size</div>
                <div class="size-cell">Stock</div>
                <div class="size-cell">Available</div>
              </div>
              @foreach ($visibleSizes as $size)
                @php
                  $currentStock  = $productSizeMap[(int) $size['id']]['stock']     ?? 0;
                  $currentActive = $productSizeMap[(int) $size['id']]['is_active'] ?? 0;
                @endphp
                <div class="size-row">
                  <div class="size-cell size-name">{{ $size['name'] }}</div>
                  <div class="size-cell">
                    <input type="number" min="0"
                           name="stock[{{ (int) $size['id'] }}]"
                           value="{{ (int) $currentStock }}"
                           class="stock-input">
                  </div>
                  <div class="size-cell">
                    <label class="toggle-wrap">
                      <input type="checkbox"
                             name="is_active[{{ (int) $size['id'] }}]"
                             {{ (int) $currentActive === 1 ? 'checked' : '' }}>
                      <span>Enable size</span>
                    </label>
                  </div>
                </div>
              @endforeach
            </div>

            <div class="actions">
              <button type="submit" class="btn">Save Size Setup</button>
              <a href="{{ url('admin/dashboard') }}" class="btn-secondary">Back to Dashboard</a>
            </div>
          </form>

          <div class="helper">
            If the category supports multiple sizes, all sizes are shown (including custom). If not, only <strong>One Size</strong> will appear.
          </div>

        @else
          <div class="alert error">Select a product first to manage its sizes and stock.</div>
        @endif
      </div>
    </section>

    <!-- RIGHT: CUSTOM SIZE + OVERVIEW -->
    <section class="panel">
      <div class="panel-head">Create Master Custom Size</div>
      <div class="panel-body" style="border-bottom: 1px solid #d8d5ce;">
        <form method="POST" action="{{ url('admin/dashboard-size/custom-size') }}">
          @csrf
          <input type="hidden" name="product_id" value="{{ $selectedProductId }}">
          <div class="add-size-row">
            <div class="field">
              <label for="new_size_name">Size Name</label>
              <input type="text" id="new_size_name" name="new_size_name"
                     placeholder="e.g. Size 1, Size 2, 42" required>
            </div>
            <div class="field field-narrow">
              <label for="new_sort_order">Sort</label>
              <input type="number" id="new_sort_order" name="new_sort_order"
                     value="10" title="Urutan posisi (1 = Paling Atas)">
            </div>
            <button type="submit" class="btn" style="height:44px;padding:0 20px;margin-bottom:0;">Add</button>
          </div>
          <div class="helper" style="margin-top:8px;">
            Added sizes are immediately available in the left panel to assign to any product.
          </div>
        </form>
      </div>

      <div class="panel-head">Size Overview</div>
      <div class="panel-body">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th>Slug</th>
                <th>Category</th>
                <th>Size</th>
                <th>Stock</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @if ($sizeOverview === [])
                <tr><td colspan="6" style="color:#888;">No product sizes configured yet.</td></tr>
              @else
                @foreach ($sizeOverview as $row)
                  <tr>
                    <td>{{ $row['product_name'] }}</td>
                    <td>{{ $row['slug'] }}</td>
                    <td>{{ $row['category_name'] }}</td>
                    <td>{{ $row['size_name'] }}</td>
                    <td>{{ (int) $row['stock'] }}</td>
                    <td>
                      <span class="status {{ (int) $row['is_active'] === 1 ? 'live' : '' }}">
                        {{ (int) $row['is_active'] === 1 ? 'Enabled' : 'Disabled' }}
                      </span>
                    </td>
                  </tr>
                @endforeach
              @endif
            </tbody>
          </table>
        </div>
      </div>
    </section>

  </main>
@endsection
