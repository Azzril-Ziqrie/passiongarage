{{-- /admin/dashboard-hero (dulu admin/dashboard-hero.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Hero Banner',
    'label' => 'Hero Slides Manager',
]])

@section('styles')
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: Arial, Helvetica, sans-serif; background: #ffffff; color: #111; }
    a { color: inherit; text-decoration: none; }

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
    .logo { width: 140px; justify-self: center; display: flex; align-items: center; justify-content: center; }
    .logo img { width: 100%; height: 36px; object-fit: contain; }
    .nav-link { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; }

    .wrap { max-width: 1440px; margin: 0 auto; border-left: 1px solid #d8d5ce; border-right: 1px solid #d8d5ce; min-height: calc(100vh - 74px); }

    .hero { padding: 22px 20px; border-bottom: 1px solid #d8d5ce; display: grid; grid-template-columns: 1.2fr .8fr; gap: 0; }
    .hero-left, .hero-right { min-width: 0; }
    .hero-right { border-left: 1px solid #d8d5ce; padding-left: 20px; }
    .eyebrow { font-size: 12px; text-transform: uppercase; letter-spacing: .7px; margin-bottom: 14px; }
    .headline { margin: 0; font-size: 36px; line-height: 1.08; text-transform: uppercase; font-weight: 400; max-width: 620px; }
    .subcopy { margin: 18px 0 0; max-width: 560px; font-size: 14px; line-height: 1.7; color: #555; }
    .hero-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 24px; }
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
    }
    .btn-secondary { background: #faf9f5; color: #111; border-color: #d8d5ce; }
    .btn-secondary:hover { background: #f4f2ec; }
    .btn-sm { height: 36px; padding: 0 14px; font-size: 10px; }
    .btn-danger { background: #fff; color: #c62828; border-color: #c62828; }
    .btn-danger:hover { background: #c62828; color: #fff; }

    .section { min-width: 0; border-bottom: 1px solid #d8d5ce; }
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
    .section-body { padding: 20px; background: #ffffff; }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .form-group { margin-bottom: 14px; }
    .form-group.full { grid-column: 1 / -1; }
    .form-group label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; color: #555; }
    .form-input, .form-textarea, .form-file {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d8d5ce;
      background: #fff;
      font-size: 13px;
      font-family: inherit;
    }
    .form-textarea { resize: vertical; min-height: 60px; }
    .form-row-check { display: flex; align-items: center; gap: 8px; }
    .form-row-check input { width: 16px; height: 16px; }
    .form-help { font-size: 11px; color: #888; margin-top: 4px; text-transform: none; }

    .alert { padding: 12px 14px; font-size: 12px; text-transform: none; letter-spacing: .02em; margin: 16px 20px 0; border: 1px solid #d8d5ce; }
    .alert.success { background: #f0f7f0; color: #2e7d32; border-color: #2e7d32; }
    .alert.error   { background: #fdf0f0; color: #c62828; border-color: #c62828; }

    .table-wrap { overflow: auto; border: 1px solid #d8d5ce; background: #faf9f5; }
    table { width: 100%; border-collapse: collapse; min-width: 720px; }
    th, td {
      border-bottom: 1px solid #e8e6df;
      padding: 14px 12px;
      text-align: left;
      font-size: 13px;
      vertical-align: middle;
    }
    th { text-transform: uppercase; letter-spacing: .6px; font-size: 12px; background: #f4f2ec; }
    .thumb-mini { width: 100px; height: 56px; border: 1px solid #e0ddd5; background: #fff; object-fit: cover; }

    .status { display: inline-block; padding: 4px 8px; border: 1px solid #d8d5ce; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; background: #faf9f5; }
    .status.live { border-color: #111; background: #f4f2ec; }
    .row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .row-actions form { display: inline; }

    .preview-img { max-width: 240px; max-height: 120px; object-fit: cover; border: 1px solid #d8d5ce; margin-top: 8px; }

    @media (max-width: 980px) {
      .hero { grid-template-columns: 1fr; }
      .hero-right { border-left: 0; padding-left: 0; margin-top: 20px; }
      .form-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
      .topbar { padding: 0 16px; }
      .headline { font-size: 28px; }
    }
  </style>
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Hero Slides Manager</h1>
        <p class="subcopy">
          Add, edit, and remove the landscape photos and videos in the homepage hero banner (one file per slide, used on desktop and mobile).
          Each slide can have its own title, subtitle, button text, and button link.
          Slides are ordered by <strong>sort order</strong> and only active slides are shown on the storefront.
        </p>
        <div class="hero-actions">
          <a href="#form-section" class="btn">{{ $editing ? 'Edit Slide' : 'Add New Slide' }}</a>
          <a href="{{ url('admin/dashboard') }}" class="btn-secondary">Back to Dashboard</a>
          <a href="{{ url('/') }}" class="btn-secondary">View Storefront</a>
        </div>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Statistics</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>Total slides:</strong> {{ count($slides) }}<br>
          <strong>Active:</strong> {{ count(array_filter($slides, static fn (array $s): bool => (int) $s['is_active'] === 1)) }}<br>
          <strong>Hidden:</strong> {{ count(array_filter($slides, static fn (array $s): bool => (int) $s['is_active'] === 0)) }}
        </p>
      </div>
    </section>

    @if ($message)
      <div class="alert success">{{ $message }}</div>
    @endif
    @if ($error)
      <div class="alert error">{{ $error }}</div>
    @endif

      <section class="section" id="form-section">
        <div class="section-head">
          <span>{{ $editing ? 'Edit Slide #' . (int) $editing['id'] : 'Add New Slide' }}</span>
          @if ($editing)
            <a href="{{ url('admin/dashboard-hero') }}" class="nav-link">Cancel edit</a>
          @endif
        </div>
        <div class="section-body">
          <form action="{{ $editing ? url('admin/dashboard-hero/update') : url('admin/dashboard-hero') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($editing)
              <input type="hidden" name="slide_id" value="{{ (int) $editing['id'] }}">
            @endif

            <div class="form-grid">
                <div class="form-group full">
                  <label for="image">Photo or Video {{ $editing ? '(leave empty to keep current)' : '' }}</label>
                  <input type="file" name="image" id="image" class="form-file" accept="image/*,video/mp4,video/webm" {{ $editing ? '' : 'required' }}>
                  @if ($editing && !empty($editing['image']))
                    @if (\App\Support\MediaFiles::isVideo((string) $editing['image']))<video class="preview-img" src="{{ asset((string) $editing['image']) }}" muted controls preload="metadata"></video>@else <img class="preview-img" src="{{ asset((string) $editing['image']) }}" alt="Current image">@endif
                  @endif
                  <p class="form-help">One landscape photo or video for all devices. Photos are compressed to WEBP. Video: MP4 or WEBM, max 35 MB, plays muted.</p>
                </div>
              <div class="form-group">
                <label for="title">Title</label>
                <input type="text" name="title" id="title" class="form-input" value="{{ (string) ($editing['title'] ?? '') }}" placeholder="Optional title">
              </div>

              <div class="form-group">
                <label for="subtitle">Subtitle</label>
                <input type="text" name="subtitle" id="subtitle" class="form-input" value="{{ (string) ($editing['subtitle'] ?? '') }}" placeholder="Optional subtitle">
              </div>

              <div class="form-group">
                <label for="button_text">Button Text</label>
                <input type="text" name="button_text" id="button_text" class="form-input" value="{{ (string) ($editing['button_text'] ?? '') }}" placeholder="e.g. Shop Now">
              </div>

              <div class="form-group">
                <label for="button_link">Button Link</label>
                <input type="text" name="button_link" id="button_link" class="form-input" value="{{ (string) ($editing['button_link'] ?? '') }}" placeholder="e.g. shop or https://...">
              </div>

              <div class="form-group">
                <label for="sort_order">Sort Order</label>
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
              <button type="submit" class="btn">{{ $editing ? 'Save Changes' : 'Add Slide' }}</button>
              @if ($editing)
                <a href="{{ url('admin/dashboard-hero') }}" class="btn btn-secondary">Cancel</a>
              @endif
            </div>
          </form>
        </div>
      </section>

      <section class="section">
        <div class="section-head">
          <span>Existing Slides</span>
          <span style="font-size:11px;color:#888;">{{ count($slides) }} slide(s)</span>
        </div>
        <div class="section-body">
          @if (!$slides)
            <p style="font-size:13px;color:#888;margin:0;">No hero slides yet. Add one using the form above.</p>
          @else
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Image</th>
                    <th>Title / Subtitle</th>
                    <th>Button</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($slides as $s)
                    <tr>
                      <td>
                        @if (\App\Support\MediaFiles::isVideo((string) $s['image']))<video class="thumb-mini" src="{{ asset((string) $s['image']) }}" muted preload="metadata"></video>@else <img class="thumb-mini" src="{{ asset((string) $s['image']) }}" alt="{{ (string) $s['title'] }}">@endif
                      </td>
                      <td>
                        <strong>{{ (string) $s['title'] }}</strong>
                        @if (!empty($s['subtitle']))
                          <br><span style="color:#888;font-size:12px;">{{ (string) $s['subtitle'] }}</span>
                        @endif
                      </td>
                      <td>
                        @if (!empty($s['button_text']))
                          {{ (string) $s['button_text'] }}
                          @if (!empty($s['button_link']))
                            <br><a href="{{ preg_match('~^(https?:)?//~i', (string) $s['button_link']) ? (string) $s['button_link'] : url(ltrim((string) $s['button_link'], '/')) }}" target="_blank" style="font-size:11px;color:#888;">{{ (string) $s['button_link'] }}</a>
                          @endif
                        @else
                          <span style="color:#bbb;">—</span>
                        @endif
                      </td>
                      <td>{{ (int) $s['sort_order'] }}</td>
                      <td>
                        <span class="status {{ (int) $s['is_active'] === 1 ? 'live' : '' }}">
                          {{ (int) $s['is_active'] === 1 ? 'Active' : 'Hidden' }}
                        </span>
                      </td>
                      <td>
                        <div class="row-actions">
                          <a href="{{ url('admin/dashboard-hero') }}?edit={{ (int) $s['id'] }}#form-section" class="btn btn-sm btn-secondary">Edit</a>
                          <form method="POST" action="{{ url('admin/dashboard-hero/toggle') }}">
                            @csrf
                            <input type="hidden" name="slide_id" value="{{ (int) $s['id'] }}">
                            <button type="submit" class="btn btn-sm btn-secondary">Toggle</button>
                          </form>
                          <form method="POST" action="{{ url('admin/dashboard-hero/delete') }}" onsubmit="return confirm('Delete this slide?');">
                            @csrf
                            <input type="hidden" name="slide_id" value="{{ (int) $s['id'] }}">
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
