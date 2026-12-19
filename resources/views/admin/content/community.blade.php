{{-- /admin/dashboard-community — foto "you and passiongarage". Disimpan di home_media (placement community). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Community',
    'label' => 'Community',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Community</h1>
        <p class="subcopy">Photos of your community, shown on the homepage between the products.</p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        @php $active = count(array_filter($items, static fn (array $i): bool => (int) $i['is_active'] === 1)); @endphp
        <p class="subcopy" style="margin-top:0;">
          <strong>{{ $active ? 'Showing' : 'Hidden' }}</strong><br>
          {{ $active ? $active.' photo(s) on the homepage.' : 'Add a photo to show the section.' }}
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section">
      <div class="section-head"><span>Title and position</span></div>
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
              <p class="form-help">The remaining products are shown below the section.</p>
            </div>
          </div>
          <div class="hero-actions"><button type="submit" class="btn">Save title</button></div>
        </form>
      </div>
    </section>

    <section class="section" id="form-section">
      <div class="section-head">
        <span>{{ $editing ? 'Edit photo' : 'Add photo' }}</span>
        @if ($editing)<a href="{{ url('admin/dashboard-community') }}" class="nav-link">Cancel edit</a>@endif
      </div>
      <div class="section-body">
        <form method="POST" enctype="multipart/form-data" action="{{ url($editing ? 'admin/dashboard-home-media/update' : 'admin/dashboard-home-media') }}">
          @csrf
          <input type="hidden" name="from" value="community">
          <input type="hidden" name="placement" value="{{ \App\Support\HomeMediaRenderer::COMMUNITY_PLACEMENT }}">
          @if ($editing)<input type="hidden" name="item_id" value="{{ (int) $editing['id'] }}">@endif

          <div class="form-grid">
            <div class="form-group full">
              <label for="media">Photo {{ $editing ? '(leave empty to keep current)' : '' }}</label>
              <input type="file" name="media" id="media" class="form-file" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" {{ $editing ? '' : 'required' }}>
              @if ($editing)@if (\App\Support\MediaFiles::isVideo((string) $editing['media']))<video class="preview-img" src="{{ asset((string) $editing['media']) }}" muted controls preload="metadata"></video>@else <img class="preview-img" src="{{ asset((string) $editing['media']) }}" alt="Current photo">@endif @endif
              <p class="form-help">Portrait photos (3:4) fit best.</p>
            </div>
            <div class="form-group">
              <label for="title">Name</label>
              <input type="text" name="title" id="title" class="form-input" value="{{ $editing['title'] ?? '' }}" placeholder="e.g. Rani">
            </div>
            <div class="form-group">
              <label for="subtitle">Instagram username</label>
              <input type="text" name="subtitle" id="subtitle" class="form-input" value="{{ $editing['subtitle'] ?? '' }}" placeholder="@username">
            </div>
            <div class="form-group">
              <label for="link">Link (optional)</label>
              <input type="text" name="link" id="link" class="form-input" value="{{ $editing['link'] ?? '' }}" placeholder="https://instagram.com/…">
            </div>
            <div class="form-group">
              <label for="sort_order">Order</label>
              <input type="number" name="sort_order" id="sort_order" class="form-input" value="{{ (int) ($editing['sort_order'] ?? 0) }}">
              <p class="form-help">Lower numbers show first.</p>
            </div>
            <div class="form-group full form-row-check">
              <input type="checkbox" name="is_active" id="is_active" value="1" @checked(!$editing || (int) $editing['is_active'] === 1)>
              <label for="is_active" style="margin:0;">Show on the homepage</label>
            </div>
          </div>
          <div class="hero-actions"><button type="submit" class="btn">{{ $editing ? 'Save changes' : 'Add photo' }}</button></div>
        </form>
      </div>
    </section>

    <section class="section">
      <div class="section-head"><span>Photos</span><span>{{ count($items) }}</span></div>
      <div class="section-body">
        @if (!$items)
          <p style="font-size:13px;color:#666;margin:0;">No photos yet. Add the first one above.</p>
        @else
          <div class="table-wrap">
            <table>
              <thead><tr><th>Photo</th><th>Name</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
              @foreach ($items as $item)
                <tr>
                  <td>@if (\App\Support\MediaFiles::isVideo((string) $item['media']))<video class="thumb-mini" src="{{ asset((string) $item['media']) }}" muted preload="metadata"></video>@else <img class="thumb-mini" src="{{ asset((string) $item['media']) }}" alt="" loading="lazy">@endif</td>
                  <td><strong>{{ $item['title'] ?: '—' }}</strong>@if ($item['subtitle'])<br>{{ $item['subtitle'] }}@endif</td>
                  <td>{{ (int) $item['sort_order'] }}</td>
                  <td><span class="status {{ (int) $item['is_active'] === 1 ? 'live' : '' }}">{{ (int) $item['is_active'] === 1 ? 'Active' : 'Hidden' }}</span></td>
                  <td>
                    <div class="row-actions">
                      <a href="{{ url('admin/dashboard-community') }}?edit={{ (int) $item['id'] }}#form-section" class="btn btn-sm btn-secondary">Edit</a>
                      @foreach (['toggle' => (int) $item['is_active'] === 1 ? 'Hide' : 'Show', 'delete' => 'Delete'] as $action => $label)
                        <form method="POST" action="{{ url('admin/dashboard-home-media/'.$action) }}" @if ($action === 'delete') onsubmit="return confirm('Delete this photo?');" @endif>
                          @csrf
                          <input type="hidden" name="from" value="community">
                          <input type="hidden" name="item_id" value="{{ (int) $item['id'] }}">
                          <button type="submit" class="btn btn-sm {{ $action === 'delete' ? 'btn-danger' : 'btn-secondary' }}">{{ $label }}</button>
                        </form>
                      @endforeach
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
