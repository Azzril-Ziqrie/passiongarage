{{-- /admin/dashboard-home-media (dulu admin/dashboard-home-media.php). --}}
@php
    $maxWidth = \App\Actions\Admin\Content\CreateHomeMedia::MAX_WIDTH;
@endphp
@extends('layouts.admin', ['admin' => [
    'title' => 'Homepage Media',
    'label' => 'Homepage Media',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Homepage Media</h1>
        <p class="subcopy">
          Swipeable rows of photos and GIFs for the homepage, including the Community cards shown between products.
          Items in a row are shown in <strong>sort order</strong>.
          Photos are compressed to WEBP automatically. For video, upload a short GIF.
        </p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Statistics</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>Total:</strong> {{ count($items) }}<br>
          <strong>Active:</strong> {{ count(array_filter($items, static fn (array $i): bool => (int) $i['is_active'] === 1)) }}
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section" id="form-section">
      <div class="section-head">
        <span>{{ $editing ? 'Edit item #' . (int) $editing['id'] : 'Add item' }}</span>
        @if ($editing)<a href="{{ url('admin/dashboard-home-media') }}" class="nav-link">Cancel edit</a>@endif
      </div>
      <div class="section-body">
        <form method="POST" enctype="multipart/form-data" action="{{ $editing ? url('admin/dashboard-home-media/update') : url('admin/dashboard-home-media') }}">
          @csrf
          @if ($editing)<input type="hidden" name="item_id" value="{{ (int) $editing['id'] }}">@endif

          <div class="form-grid">
            <div class="form-group full">
              <label for="media">Photo or GIF {{ $editing ? '(leave empty to keep current)' : '' }}</label>
              <input type="file" name="media" id="media" class="form-file" accept="image/jpeg,image/png,image/webp,image/gif" {{ $editing ? '' : 'required' }}>
              @if ($editing)<img class="preview-img" src="{{ asset((string) $editing['media']) }}" alt="Current media">@endif
              <p class="form-help">JPG, PNG, WEBP (auto-compressed to WEBP, max width {{ $maxWidth }}px) or GIF (kept as-is, max 8 MB).</p>
            </div>

            <div class="form-group">
              <label for="placement">Placement</label>
              <select name="placement" id="placement" class="form-input">
                @foreach (\App\Support\HomeMediaRenderer::PLACEMENTS as $value => $label)
                  <option value="{{ $value }}" {{ ($editing['placement'] ?? 'top') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
              <p class="form-help">“Journal” photos are cropped to 16:9 landscape automatically (a 1600×900 photo needs no cropping). Caption, small text and link are shown under the photo; a link adds a “Read more”. For “Community”, Caption is the name and Small text is the @username; portrait (3:4) photos fit best.</p>
            </div>

            <div class="form-group">
              <label for="title">Caption</label>
              <input type="text" name="title" id="title" class="form-input" value="{{ $editing['title'] ?? '' }}" placeholder="Optional">
            </div>
            <div class="form-group">
              <label for="subtitle">Small text</label>
              <input type="text" name="subtitle" id="subtitle" class="form-input" value="{{ $editing['subtitle'] ?? '' }}" placeholder="Optional">
            </div>
            <div class="form-group">
              <label for="link">Link</label>
              <input type="text" name="link" id="link" class="form-input" value="{{ $editing['link'] ?? '' }}" placeholder="e.g. shop.php or https://…">
            </div>
            <div class="form-group">
              <label for="sort_order">Sort order</label>
              <input type="number" name="sort_order" id="sort_order" class="form-input" value="{{ (int) ($editing['sort_order'] ?? 0) }}">
              <p class="form-help">Lower numbers show first.</p>
            </div>
            <div class="form-group">
              <label>Status</label>
              <label class="form-row-check">
                <input type="checkbox" name="is_active" value="1" {{ !$editing || (int) $editing['is_active'] === 1 ? 'checked' : '' }}>
                <span>Active (show on storefront)</span>
              </label>
            </div>
          </div>

          <div class="hero-actions" style="margin-top:14px;">
            <button type="submit" class="btn">{{ $editing ? 'Save changes' : 'Add item' }}</button>
          </div>
        </form>
      </div>
    </section>

    <section class="section">
      <div class="section-head"><span>Community section</span></div>
      <div class="section-body">
        <form method="POST" action="{{ url('admin/dashboard-home-media/community') }}">
          @csrf
          <div class="form-grid">
            <div class="form-group">
              <label for="community_title">Section title</label>
              <input type="text" name="community_title" id="community_title" class="form-input" maxlength="{{ \App\Support\CommunityRules::TITLE_MAX }}" value="{{ $community['title'] }}" placeholder="Leave empty to hide the title">
            </div>
            <div class="form-group">
              <label for="products_before">Products above the section</label>
              <input type="number" name="products_before" id="products_before" class="form-input" min="0" max="{{ \App\Support\CommunityRules::PRODUCTS_BEFORE_MAX }}" value="{{ $community['products_before'] }}" required>
              <p class="form-help">The remaining products are shown below the section. Order: products → Community → products → bottom banner.</p>
            </div>
          </div>
          <p class="form-help">Add the cards with the form above, using placement “Community”. The section stays hidden until at least one card is active.</p>
          <div class="hero-actions" style="margin-top:14px;">
            <button type="submit" class="btn">Save section</button>
          </div>
        </form>
      </div>
    </section>

    <section class="section">
      <div class="section-head"><span>Items</span><span style="font-size:11px;color:#888;">{{ count($items) }} item(s)</span></div>
      <div class="section-body">
        @if (!$items)
          <p style="font-size:13px;color:#888;margin:0;">Nothing yet. Add a photo or GIF above.</p>
        @else
          <div class="table-wrap">
            <table>
              <thead><tr><th>Preview</th><th>Caption</th><th>Placement</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
              @foreach ($items as $item)
                <tr>
                  <td><img class="thumb-mini" src="{{ asset((string) $item['media']) }}" alt="" loading="lazy"></td>
                  <td>@if ($item['title'])<strong>{{ $item['title'] }}</strong>@else<span style="color:#bbb;">—</span>@endif
                      @if ($item['subtitle'])<br><span style="color:#888;font-size:12px;">{{ $item['subtitle'] }}</span>@endif</td>
                  <td>{{ \App\Support\HomeMediaRenderer::PLACEMENTS[$item['placement']] ?? $item['placement'] }}</td>
                  <td>{{ (int) $item['sort_order'] }}</td>
                  <td><span class="status {{ (int) $item['is_active'] === 1 ? 'live' : '' }}">{{ (int) $item['is_active'] === 1 ? 'Active' : 'Hidden' }}</span></td>
                  <td>
                    <div class="row-actions">
                      <a href="{{ url('admin/dashboard-home-media') }}?edit={{ (int) $item['id'] }}#form-section" class="btn btn-sm btn-secondary">Edit</a>
                      <form method="POST" action="{{ url('admin/dashboard-home-media/toggle') }}">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ (int) $item['id'] }}">
                        <button type="submit" class="btn btn-sm btn-secondary">Toggle</button>
                      </form>
                      <form method="POST" action="{{ url('admin/dashboard-home-media/delete') }}" onsubmit="return confirm('Delete this item?');">
                        @csrf
                        <input type="hidden" name="item_id" value="{{ (int) $item['id'] }}">
                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </section>
  </main>
@endsection
