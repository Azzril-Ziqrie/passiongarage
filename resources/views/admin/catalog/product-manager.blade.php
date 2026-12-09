{{--
  Dulu admin/dashboard-product.php — buat / edit produk (harga USD, kategori, gambar, ukuran & stok) + 12 produk terbaru.
  Form disimpan ke POST /admin/dashboard-product (action "" = URL halaman ini, termasuk ?edit=ID).
--}}
@extends('layouts.admin', ['admin' => ['title' => 'Product Manager']])

@php
    $brandName = \App\Support\Brand::NAME;
    $productsUrl = url('admin/dashboard-product');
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
    .logo img {
      width: 100%;
      height: 36px;
      object-fit: contain;
    }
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
      display: grid;
      grid-template-columns: 1.2fr .8fr;
      gap: 0;
    }
    .hero-left { min-width: 0; }
    .hero-right {
      border-left: 1px solid #d8d5ce;
      padding-left: 20px;
      display: flex;
      align-items: flex-end;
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
      max-width: 620px;
    }
    .subcopy {
      margin: 18px 0 0;
      max-width: 480px;
      font-size: 14px;
      line-height: 1.7;
      color: #555;
    }
    .hero-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 24px;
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
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      outline: none;
      transition: border-color .2s, background .2s;
    }
    .btn:hover { background: #000; }
    .btn-secondary {
      background: #faf9f5;
      color: #111;
      border-color: #d8d5ce;
    }
    .btn-secondary:hover { background: #f4f2ec; }

    /* ── SECTION GRID ─────────────────────────────────── */
    .section-grid {
      display: grid;
      grid-template-columns: 1.1fr .9fr;
    }
    .section {
      min-width: 0;
      border-right: 1px solid #d8d5ce;
      border-bottom: 1px solid #d8d5ce;
    }
    .section:nth-child(2n) { border-right: 0; }
    .section-head {
      padding: 18px 20px;
      border-bottom: 1px solid #d8d5ce;
      text-transform: uppercase;
      letter-spacing: .7px;
      font-size: 13px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      background: #faf9f5;
    }
    .section-head span:last-child { color: #888; font-size: 12px; }
    .section-body {
      padding: 20px;
      background: #ffffff;
    }

    /* ── ALERT ────────────────────────────────────────── */
    .alert {
      padding: 14px 18px;
      background: #111;
      color: #fff;
      font-size: 12px;
      letter-spacing: .6px;
      text-transform: uppercase;
      margin-bottom: 20px;
    }
    .alert.error {
      background: #faf9f5;
      color: #111;
      border: 1px solid #d8d5ce;
    }

    /* ── FORM ─────────────────────────────────────────── */
    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
    }
    .form-group { margin-bottom: 14px; }
    .form-group-full { grid-column: 1 / -1; margin-bottom: 14px; }
    .form-label {
      display: block;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .6px;
      margin-bottom: 8px;
      color: #333;
    }
    .form-input,
    .form-select,
    .form-textarea {
      width: 100%;
      height: 44px;
      padding: 0 14px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
      font-size: 13px;
      font-family: inherit;
      outline: none;
      transition: border-color .2s, background .2s;
      color: #111;
    }
    .form-input:focus,
    .form-select:focus,
    .form-textarea:focus {
      border-color: #111;
      background: #fff;
    }
    .form-textarea {
      height: auto;
      min-height: 120px;
      padding: 12px 14px;
      resize: vertical;
      line-height: 1.6;
    }
    input[type="file"].form-input {
      padding-top: 11px;
      cursor: pointer;
    }
    .form-hint {
      font-size: 11px;
      color: #666;
      margin-top: 6px;
      display: block;
      text-transform: none;
    }
    .checkbox-row {
      display: flex;
      align-items: center;
      gap: 10px;
      min-height: 44px;
      padding: 0 14px;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
    }
    .checkbox-row input[type="checkbox"] {
      width: 16px;
      height: 16px;
      cursor: pointer;
      accent-color: #111;
    }
    .checkbox-row label {
      font-size: 13px;
      cursor: pointer;
      text-transform: none;
      letter-spacing: 0;
    }
    .subhead {
      margin: 18px 0 14px;
      padding-top: 16px;
      border-top: 1px solid #d8d5ce;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .7px;
      color: #888;
    }
    .form-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 20px;
    }

    /* ── TABLE ────────────────────────────────────────── */
    .table-wrap {
      overflow: auto;
      border: 1px solid #d8d5ce;
      background: #faf9f5;
    }
    table { width: 100%; border-collapse: collapse; min-width: 680px; }
    th, td {
      border-bottom: 1px solid #e8e6df;
      padding: 12px 10px;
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
    .thumb-mini {
      width: 48px;
      height: 62px;
      border: 1px solid #e0ddd5;
      background: #fff;
      object-fit: cover;
      display: block;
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
    @media (max-width: 1080px) {
      .section-grid { grid-template-columns: 1fr; }
      .section { border-right: 0; }
      .hero { grid-template-columns: 1fr; }
      .hero-right { border-left: 0; padding-left: 0; margin-top: 16px; }
    }
    @media (max-width: 640px) {
      .topbar { padding: 0 16px; }
      .headline { font-size: 28px; }
      .form-grid { grid-template-columns: 1fr; }
      .form-actions { flex-direction: column; }
      .btn, .btn-secondary { width: 100%; }
    }

    /* Size-specific styles */
    .size-entry {
      border: 1px solid #e0e0e0;
      border-radius: 4px;
      padding: 16px;
      margin-bottom: 12px;
      background: #faf9f5;
    }
    .size-entry-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }
    .size-entry-header h3 {
      margin: 0;
      font-size: 14px;
      color: #111;
    }
    .remove-size-btn {
      background: transparent;
      border: none;
      color: #e53935;
      font-size: 12px;
      cursor: pointer;
      padding: 0;
    }
    .remove-size-btn:hover {
      color: #b71c1c;
    }
    .size-fields {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 12px;
    }
    .size-field {
      display: flex;
      flex-direction: column;
    }
    .color-field { display: flex; gap: 8px; align-items: center; }
    .color-swatch-input { flex: none; width: 44px; height: 44px; padding: 3px; border: 1px solid #d8d5ce; background: #faf9f5; cursor: pointer; }
    .size-field label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .6px;
      margin-bottom: 4px;
      color: #333;
    }
    /* Tombol Delete produk kini form POST (dulu link GET ?delete=ID); tampil sama seperti link. */
    .inline-delete-form { display: inline; margin: 0; }
    .inline-delete-form button { font-family: inherit; }
  </style>
@endsection

@section('topbar')
  <header class="topbar">
    <div class="topbar__left">
      <a href="{{ url('/') }}" class="nav-link">Storefront</a>
    </div>
    <a href="{{ url('admin/dashboard') }}" class="logo" aria-label="{{ $brandName }} Admin">
      <span class="brand"><span class="brand__name">{{ $brandName }}</span></span>
    </a>
    <div class="topbar__right">
      <span class="nav-link">Admin</span>
    </div>
  </header>
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ $brandName }} Admin / Products</div>
        <h1 class="headline">{{ $editProduct ? 'Edit Product' : 'Create New Product' }}</h1>
        <p class="subcopy">
          @if ($editProduct)
            Update product details, prices, images, and size inventory. Changes apply to the storefront immediately after saving.
          @else
            Upload products with USD pricing, category structures, active statuses, thumbnail, and detail images.
            Now with size management!
          @endif
        </p>
        <div class="hero-actions">
          <a href="{{ url('admin/dashboard') }}" class="btn-secondary">← Back to Dashboard</a>
          @if ($editProduct)
            <a href="{{ $productsUrl }}" class="btn-secondary">+ Create New</a>
          @endif
        </div>
      </div>
      <div class="hero-right">
      </div>
    </section>

    <section class="section-grid">

      <div class="section">
        <div class="section-head">
          <span>Product Details</span>
          <span>Prices in USD</span>
        </div>
        <div class="section-body">

          @if ($message !== '')
            <div class="alert">{{ $message }}</div>
          @endif
          @if ($error !== '')
            <div class="alert error">{{ $error }}</div>
          @endif

          <form method="POST" action="" enctype="multipart/form-data">
            @csrf
            @if ($editProduct)
              <input type="hidden" name="product_id" value="{{ (int) $editProduct['id'] }}">
            @endif

            <div class="form-grid">

              <div class="form-group">
                <label class="form-label" for="name">Product Name</label>
                <input type="text" id="name" name="name" class="form-input"
                       value="{{ old('name', $editProduct['name'] ?? '') }}" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="slug">Slug</label>
                <input type="text" id="slug" name="slug" class="form-input"
                       value="{{ old('slug', $editProduct['slug'] ?? '') }}"
                       placeholder="product-name" required>
              </div>

              <div class="form-group-full">
                <label class="form-label" for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-select" required>
                  <option value="">Select Category</option>
                  @php $selectedCategory = (string) old('category_id', $editProduct['category_id'] ?? ''); @endphp
                  @foreach ($categories as $category)
                    <option value="{{ (int) $category['id'] }}" data-slug="{{ strtolower((string) $category['slug']) }}" data-has-size="{{ (int) ($category['has_size'] ?? 1) === 1 ? '1' : '0' }}"
                      {{ $selectedCategory === (string) $category['id'] ? 'selected' : '' }}>
                      {{ $category['path'] ?? $category['name'] }}
                    </option>
                  @endforeach
                </select>
              </div>

              <div class="form-group-full">
                <label class="form-label">New Arrival</label>
                <div class="checkbox-row">
                  <input type="checkbox" id="is_new" name="is_new" value="1"
                         {{ ($isRepost ? old('is_new') !== null : !empty($editProduct['is_new'])) ? 'checked' : '' }}>
                  <label for="is_new">Is this a new product? Also list it in the “New” category</label>
                </div>
                <span class="form-hint" id="isNewHint">The product keeps its main category above and also appears when shoppers open the New category.</span>
              </div>

              <div class="form-group">
                <label class="form-label" for="price_usd">Price USD</label>
                <input type="number" step="0.01" min="0" id="price_usd" name="price_usd"
                       class="form-input"
                       value="{{ old('price_usd', $editProduct['price_usd'] ?? '0.00') }}" required>
              </div>

              <div class="form-group">
                <label class="form-label" for="weight_gram">Weight (gram)</label>
                <input type="number" step="1" min="1" id="weight_gram" name="weight_gram"
                       class="form-input"
                       value="{{ (string) old('weight_gram', $editProduct['weight_gram'] ?? '1000') }}" required>
                <div class="form-hint">Berat 1 pcs setelah dikemas. Dipakai untuk menghitung ongkir.</div>
              </div>

              <div class="form-group">
                <label class="form-label" for="thumbnail_file">Thumbnail Image</label>
                @if ($editProduct && !empty($editProduct['thumbnail']))
                  <div class="form-hint" style="margin-bottom: 8px;">
                    Current: <img src="{{ asset($editProduct['thumbnail']) }}" alt="thumb" style="width:48px;height:62px;object-fit:cover;vertical-align:middle;border:1px solid #d8d5ce;">
                  </div>
                @endif
                <input type="file" id="thumbnail_file" name="thumbnail_file"
                       class="form-input" accept="image/*" {{ $editProduct ? '' : 'required' }}>
                @if ($editProduct)
                  <span class="form-hint">Leave empty to keep the current thumbnail.</span>
                @endif
              </div>

              <div class="form-group">
                <label class="form-label" for="size_chart_file">Size Chart Image (Optional)</label>
                @if ($editProduct && !empty($editProduct['size_chart_image']))
                  <div class="form-hint" style="margin-bottom: 8px;">
                    Current: <img src="{{ asset($editProduct['size_chart_image']) }}" alt="size chart" style="width:48px;height:62px;object-fit:cover;vertical-align:middle;border:1px solid #d8d5ce;">
                  </div>
                @endif
                <input type="file" id="size_chart_file" name="size_chart_file"
                       class="form-input" accept="image/*">
                <span class="form-hint">Leave empty to keep the current size chart.</span>
              </div>

              <div class="form-group-full">
                <label class="form-label" for="description">Description</label>
                <textarea id="description" name="description" class="form-textarea"
                          placeholder="Write product description...">{{ old('description', $editProduct['description'] ?? '') }}</textarea>
              </div>

              <div class="form-group-full">
                <label class="form-label" for="composition">Composition</label>
                <textarea id="composition" name="composition" class="form-textarea"
                          placeholder="e.g. 100% Cotton, Heavyweight...">{{ old('composition', $editProduct['composition'] ?? '') }}</textarea>
              </div>

              <div class="form-group-full">
                <label class="form-label" for="care">Care Instructions</label>
                <textarea id="care" name="care" class="form-textarea"
                          placeholder="e.g. Machine wash cold, do not tumble dry...">{{ old('care', $editProduct['care'] ?? '') }}</textarea>
              </div>

              <div class="form-group-full">
                <label class="form-label">Publish Status</label>
                <div class="checkbox-row">
                  <input type="checkbox" id="is_active" name="product_is_active"
                         {{ old('product_is_active', $editProduct['is_active'] ?? '1') ? 'checked' : '' }}>
                  <label for="is_active">Set product as active (visible on storefront)</label>
                </div>
              </div>

              <!-- Stok untuk kategori tanpa ukuran (disimpan sebagai One Size) -->
              @php
                $oneSizeStockDefault = 0;
                foreach ($editProductSizes as $ps) { $oneSizeStockDefault += (int) ($ps['stock'] ?? 0); }
              @endphp
              <div class="form-group-full" id="oneSizeBlock" hidden>
                <label class="form-label" for="one_size_stock">Stock</label>
                <input type="number" id="one_size_stock" name="one_size_stock" min="0" class="form-input"
                       value="{{ old('one_size_stock', $oneSizeStockDefault) }}">
                <span class="form-hint">This category has no sizes, so you only need to fill in the stock.</span>
              </div>

              <!-- Product Sizes Section -->
              <div class="form-group-full" id="sizesBlock">
                <div class="section-head">
                  <span>Product Sizes</span>
                  <span>Stock & Availability</span>
                </div>
                <p class="form-hint" style="margin:10px 0">Each row is one size with its own stock.</p>
                <div id="sizeEntriesContainer">
                  @php
                    // Saat edit tampilkan ukuran yang ada; kalau tidak, satu baris kosong.
                    $initialSizeEntries = $editProductSizes !== [] ? $editProductSizes : [[
                        'size_id'   => 0,
                        'stock'     => 0,
                        'is_active' => 1,
                    ]];
                  @endphp
                  @foreach ($initialSizeEntries as $sizeEntry)
                    <div class="size-entry">
                      <div class="size-entry-header">
                        <h3>Size Entry</h3>
                        <button type="button" class="remove-size-btn">Remove</button>
                      </div>
                      <div class="size-fields">
                        <div class="size-field">
                          <label>Size</label>
                          <select name="size_id[]" class="form-input" required>
                            <option value="">Select Size</option>
                            @foreach ($sizes as $size)
                              <option value="{{ (int) $size['id'] }}"
                                {{ (int) $sizeEntry['size_id'] === (int) $size['id'] ? 'selected' : '' }}>
                                {{ $size['name'] }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                        <div class="size-field">
                          <label>Stock</label>
                          <input type="number" name="stock[]" min="0" value="{{ (int) $sizeEntry['stock'] }}" class="form-input" required>
                        </div>
                        <div class="size-field">
                          <label>Active</label>
                          {{-- Selalu terkirim satu nilai per baris (0/1), supaya status aktif tidak bergeser ke baris lain. --}}
                          <input type="hidden" name="is_active[]" value="{{ (int) $sizeEntry['is_active'] === 1 ? '1' : '0' }}" class="js-variant-active-value">
                          <input type="checkbox" value="1"
                                 class="form-input js-variant-active" {{ (int) $sizeEntry['is_active'] === 1 ? 'checked' : '' }}>
                        </div>
                      </div>
                    </div>
                  @endforeach
                </div>
                <div class="form-actions" style="margin-top: 0; justify-content: flex-start;">
                  <button type="button" id="addSizeBtn" class="btn-secondary">Add Size</button>
                </div>
              </div>

            </div>

            <div class="subhead">Detail Images</div>

            @if ($editProductImages !== [])
              <div class="form-group">
                <label class="form-label">Existing Detail Images</label>
                <div style="display:flex;flex-wrap:wrap;gap:12px;">
                  @foreach ($editProductImages as $img)
                    <label style="display:flex;flex-direction:column;align-items:center;gap:6px;font-size:11px;text-transform:uppercase;letter-spacing:.6px;color:#333;">
                      <img src="{{ asset($img['image_path']) }}" alt="detail" style="width:80px;height:104px;object-fit:cover;border:1px solid #d8d5ce;">
                      <span>
                        <input type="checkbox" name="delete_images[]" value="{{ (int) $img['id'] }}">
                        Delete
                      </span>
                    </label>
                  @endforeach
                </div>
                <span class="form-hint">Tick the checkbox to remove an image when you save.</span>
              </div>
            @endif

            <div class="form-group">
              <label class="form-label" for="detail_images">{{ $editProduct ? 'Add More Detail Images' : 'Upload Detail Images' }}</label>
              <input type="file" id="detail_images" name="detail_images[]"
                     class="form-input" accept="image/*" multiple>
              <span class="form-hint">
                {{ $editProduct ? 'New images will be appended to existing ones.' : 'You can select multiple images.' }}
                Files are saved to <strong>assets/images/products/</strong> and linked in the database.
              </span>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn">{{ $editProduct ? 'Update Product' : 'Save Product' }}</button>
              @if ($editProduct)
                <a href="{{ $productsUrl }}" class="btn-secondary">Cancel</a>
              @else
                <a href="{{ url('admin/dashboard') }}" class="btn-secondary">Back to Dashboard</a>
              @endif
            </div>
          </form>
        </div>
      </div>

      <div class="section">
        <div class="section-head">
          <span>All Products</span>
          <span>{{ count($recentProducts) }} total</span>
        </div>
        <div class="section-body">
          <input type="search" id="product-filter" class="form-input" placeholder="Search by name or category..."
                 style="margin-bottom:12px;" autocomplete="off">
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Thumb</th>
                  <th>Name</th>
                  <th>Category</th>
                  <th>Price USD</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @if ($recentProducts === [])
                  <tr><td colspan="6" style="color:#888;">No products yet.</td></tr>
                @else
                  @foreach ($recentProducts as $item)
                    <tr class="product-row" data-search="{{ mb_strtolower(($item['name'] ?? '').' '.($item['category_name'] ?? '')) }}">
                      <td>
                        @if (!empty($item['thumbnail']))
                          <img class="thumb-mini"
                               src="{{ asset($item['thumbnail']) }}"
                               alt="{{ $item['name'] }}">
                        @endif
                      </td>
                      <td>{{ $item['name'] }}</td>
                      <td>
                        {{ $item['category_name'] ?? 'Uncategorized' }}
                        @if (!empty($item['is_new']))<span class="status live" style="margin-left:4px;">New</span>@endif
                      </td>
                      <td>{{ $item['price_label'] }}</td>
                      <td>
                        <span class="status {{ (int) $item['is_active'] === 1 ? 'live' : '' }}">
                          {{ (int) $item['is_active'] === 1 ? 'Active' : 'Draft' }}
                        </span>
                      </td>
                      <td>
                        <a href="{{ $productsUrl }}?edit={{ (int) $item['id'] }}"
                           class="btn-secondary"
                           style="height:32px;padding:0 12px;font-size:11px;margin-right:6px;">Edit</a>
                        <form method="POST" action="{{ url('admin/dashboard-product/delete') }}" class="inline-delete-form"
                              onsubmit="return confirm('Delete this product? This cannot be undone.');">
                          @csrf
                          <input type="hidden" name="product_id" value="{{ (int) $item['id'] }}">
                          <button type="submit"
                                  class="btn-secondary"
                                  style="height:32px;padding:0 12px;font-size:11px;border-color:#e53935;color:#e53935;">Delete</button>
                        </form>
                      </td>
                    </tr>
                  @endforeach
                @endif
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </section>
  </main>
@endsection

@section('scripts')
  <script>
    (function () {
      var f = document.getElementById('product-filter');
      if (!f) return;
      f.addEventListener('input', function () {
        var q = f.value.trim().toLowerCase();
        document.querySelectorAll('tr.product-row').forEach(function (r) {
          r.style.display = r.dataset.search.indexOf(q) === -1 ? 'none' : '';
        });
      });
    })();
  </script>
  <script>
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');

    if (nameInput && slugInput) {
      nameInput.addEventListener('input', function () {
        if (slugInput.dataset.edited === 'true') return;
        slugInput.value = nameInput.value
          .toLowerCase().trim()
          .replace(/[^a-z0-9\s-]/g, '')
          .replace(/\s+/g, '-')
          .replace(/-+/g, '-');
      });
      slugInput.addEventListener('input', function () {
        slugInput.dataset.edited = slugInput.value.trim() !== '' ? 'true' : 'false';
      });
    }

    // "New" checkbox: tidak perlu kalau kategori utamanya sudah New
    (function () {
      const catSelect = document.getElementById('category_id');
      const newBox    = document.getElementById('is_new');
      const hint      = document.getElementById('isNewHint');
      if (!catSelect || !newBox) return;
      const defaultHint = hint ? hint.textContent : '';
      function syncNew() {
        const opt = catSelect.options[catSelect.selectedIndex];
        const isNewCat = opt && opt.dataset.slug === 'new';
        newBox.disabled = isNewCat;
        if (isNewCat) newBox.checked = false;
        if (hint) hint.textContent = isNewCat ? 'The main category is already New.' : defaultHint;
      }
      catSelect.addEventListener('change', syncNew);
      syncNew();
    })();

    // Size management
    document.addEventListener('DOMContentLoaded', function () {
      const sizeEntriesContainer = document.getElementById('sizeEntriesContainer');
      const addSizeBtn = document.getElementById('addSizeBtn');

      // Get the first size entry to use as template
      const firstSizeEntry = sizeEntriesContainer.querySelector('.size-entry');

      // Start index based on existing entries (handles edit mode with multiple sizes)
      let sizeIndex = sizeEntriesContainer.querySelectorAll('.size-entry').length;

      sizeEntriesContainer.addEventListener('change', function (event) {
        if (!event.target.classList.contains('js-variant-active')) return;
        const hidden = event.target.parentElement.querySelector('input.js-variant-active-value');
        if (hidden) hidden.value = event.target.checked ? '1' : '0';
      });
      function addSizeEntry() {
        // Clone the first entry
        const newEntry = firstSizeEntry.cloneNode(true);

        // Reset form values in the clone
        const selects = newEntry.querySelectorAll('select[name="size_id[]"]');
        const inputs = newEntry.querySelectorAll('input[name="stock[]"]');
        const checkboxes = newEntry.querySelectorAll('input.js-variant-active');

        selects.forEach(select => {
          select.name = 'size_id[]';
          select.selectedIndex = 0;
        });

        inputs.forEach(input => {
          input.name = 'stock[]';
          input.value = '0';
        });

        checkboxes.forEach(checkbox => {
          checkbox.checked = true;
        });
        newEntry.querySelectorAll('input.js-variant-active-value').forEach(hidden => { hidden.value = '1'; });

        newEntry.querySelectorAll('input[name="color_name[]"]').forEach(i => { i.value = ''; });
        newEntry.querySelectorAll('input[name="color_hex[]"]').forEach(i => { i.value = '#111111'; });

        // Add remove button functionality
        const removeBtn = newEntry.querySelector('.remove-size-btn');
        removeBtn.addEventListener('click', function () {
          if (sizeEntriesContainer.children.length > 1) {
            newEntry.remove();
          }
        });

        sizeEntriesContainer.appendChild(newEntry);
        sizeIndex++;
      }

      // Add remove button functionality to existing entries
      const removeButtons = sizeEntriesContainer.querySelectorAll('.remove-size-btn');
      removeButtons.forEach(button => {
        button.addEventListener('click', function () {
          if (sizeEntriesContainer.children.length > 1) {
            button.closest('.size-entry').remove();
          }
        });
      });

      addSizeBtn.addEventListener('click', addSizeEntry);

      // Kategori tanpa ukuran: sembunyikan baris ukuran, cukup isi stok (disimpan sebagai One Size)
      (function () {
        const catSel     = document.getElementById('category_id');
        const sizesBlock = document.getElementById('sizesBlock');
        const oneBlock   = document.getElementById('oneSizeBlock');
        if (!catSel || !sizesBlock || !oneBlock) return;
        function syncSizes() {
          const opt = catSel.options[catSel.selectedIndex];
          const noSize = !!(opt && opt.value && opt.dataset.hasSize === '0');
          sizesBlock.hidden = noSize;
          oneBlock.hidden = !noSize;
          // disabled = tidak ikut dikirim & tidak dicek "required"
          sizesBlock.querySelectorAll('select, input').forEach(el => { el.disabled = noSize; });
          oneBlock.querySelectorAll('input').forEach(el => { el.disabled = !noSize; el.required = noSize; });
        }
        catSel.addEventListener('change', syncSizes);
        addSizeBtn.addEventListener('click', () => setTimeout(syncSizes));
        syncSizes();
      })();

      // Pilihan warna untuk foto = nama warna yang sedang diisi di baris ukuran
      const imgColorSel = document.getElementById('detail_image_color');
      if (imgColorSel) {
        const refreshImgColors = function () {
          const names = [];
          document.querySelectorAll('input[name="color_name[]"]').forEach(i => {
            const v = i.value.trim();
            if (v && !names.some(n => n.toLowerCase() === v.toLowerCase())) names.push(v);
          });
          const current = imgColorSel.value;
          imgColorSel.innerHTML = '';
          imgColorSel.add(new Option('All colors (default photos)', ''));
          names.forEach(n => imgColorSel.add(new Option(n, n)));
          imgColorSel.value = names.includes(current) ? current : '';
        };
        imgColorSel.addEventListener('mousedown', refreshImgColors);
        imgColorSel.addEventListener('focus', refreshImgColors);
      }

      // Pilih nama warna umum -> swatch ikut terisi
      const presetHex = { black:'#111111', white:'#ffffff', 'off white':'#f5f2ea', cream:'#efe6d2', beige:'#d8c8a8', grey:'#9a9a9a', charcoal:'#3a3a3c',
        navy:'#1c2a4a', blue:'#2f5fb3', green:'#2e6b43', olive:'#6b6b2e', brown:'#6b4a2e', red:'#c0262d', burgundy:'#6d1f2c', pink:'#e9a7b5' };
      sizeEntriesContainer.addEventListener('input', function (e) {
        if (!e.target.matches('.color-name-input')) return;
        const hex = presetHex[e.target.value.trim().toLowerCase()];
        const swatch = e.target.closest('.color-field').querySelector('.color-swatch-input');
        if (hex && swatch) swatch.value = hex;
      });
    });
  </script>
@endsection
