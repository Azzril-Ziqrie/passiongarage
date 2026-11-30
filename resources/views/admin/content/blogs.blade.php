{{-- /admin/dashboard-blogs (dulu admin/dashboard-blogs.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Research / Blog Manager',
]])

@section('styles')
  <style>
    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; }
    body { font-family: Arial, Helvetica, sans-serif; background: #fff; color: #111; }
    a { color: inherit; text-decoration: none; }

    .topbar {
      height: 74px;
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      padding: 0 22px;
      background: #fff;
      border-bottom: 1px solid #d8d5ce;
    }
    .topbar__left, .topbar__right { display: flex; align-items: center; gap: 18px; }
    .topbar__right { justify-content: flex-end; }
    .logo { width: 140px; justify-self: center; display: flex; align-items: center; justify-content: center; }
    .logo img { width: 100%; height: 36px; object-fit: contain; }
    .nav-link { font-size: 12px; text-transform: uppercase; letter-spacing: .6px; }

    .wrap {
      max-width: 1440px;
      margin: 0 auto;
      border-left: 1px solid #d8d5ce;
      border-right: 1px solid #d8d5ce;
      min-height: calc(100vh - 74px);
    }

    .hero {
      padding: 22px 20px;
      border-bottom: 1px solid #d8d5ce;
    }
    .eyebrow { font-size: 12px; text-transform: uppercase; letter-spacing: .7px; margin-bottom: 14px; }
    .headline { margin: 0; font-size: 32px; line-height: 1.1; text-transform: uppercase; font-weight: 400; }
    .subcopy { margin: 14px 0 0; max-width: 720px; font-size: 13px; line-height: 1.7; color: #555; }
    .hero-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 18px; }

    .btn, .btn-secondary {
      height: 44px;
      border: 1px solid #111;
      background: #111;
      color: #fff;
      padding: 0 18px;
      text-transform: uppercase;
      font-size: 11px;
      letter-spacing: .6px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
    }
    .btn-secondary { background: #faf9f5; color: #111; border-color: #d8d5ce; }
    .btn-secondary:hover { background: #f4f2ec; }
    .btn-sm { height: 32px; padding: 0 12px; font-size: 10px; }

    .alert { padding: 12px 14px; border: 1px solid #d8d5ce; background: #faf9f5; margin: 16px 20px 0; font-size: 13px; }
    .alert.success { border-color: #111; background: #f4f2ec; }
    .alert.error   { border-color: #b66; background: #fbeeee; color: #800; }

    .section-grid { display: grid; grid-template-columns: 1fr 1.6fr; }
    .section { border-right: 1px solid #d8d5ce; border-bottom: 1px solid #d8d5ce; }
    .section:nth-child(2n) { border-right: 0; }
    .section-head { padding: 16px 20px; background: #faf9f5; text-transform: uppercase; font-size: 12px; letter-spacing: .7px; border-bottom: 1px solid #d8d5ce; }
    .section-body { padding: 20px; }

    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; margin-bottom: 6px; color: #555; }
    .form-input, .form-textarea, .form-file {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #d8d5ce;
      background: #fff;
      font-size: 13px;
      font-family: inherit;
    }
    .form-textarea { min-height: 220px; resize: vertical; line-height: 1.5; }
    .form-file { padding: 6px 10px; }
    .form-row { display: flex; gap: 14px; }
    .form-row > .form-group { flex: 1; }
    .form-help { font-size: 11px; color: #888; margin-top: 4px; }
    .form-check { display: flex; align-items: center; gap: 8px; font-size: 12px; }
    .form-check input { width: 16px; height: 16px; }

    .table-wrap { overflow: auto; border: 1px solid #d8d5ce; background: #faf9f5; }
    table { width: 100%; border-collapse: collapse; min-width: 760px; }
    th, td { border-bottom: 1px solid #e8e6df; padding: 12px; text-align: left; font-size: 13px; vertical-align: top; }
    th { text-transform: uppercase; letter-spacing: .6px; font-size: 11px; background: #f4f2ec; }
    .thumb-mini { width: 60px; height: 40px; object-fit: cover; border: 1px solid #e0ddd5; background: #fff; }

    .status { display: inline-block; padding: 4px 8px; border: 1px solid #d8d5ce; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; background: #faf9f5; }
    .status.live { border-color: #111; background: #f4f2ec; }
    .status.draft { border-color: #aaa; background: #faf9f5; color: #888; }

    .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 10px; }
    .gallery-grid .item { position: relative; border: 1px solid #d8d5ce; background: #faf9f5; padding: 6px; }
    .gallery-grid .item img { width: 100%; height: 80px; object-fit: cover; display: block; }
    .gallery-grid .item form { position: absolute; top: 4px; right: 4px; }
    .gallery-grid .item button { background: #111; color: #fff; border: none; padding: 3px 6px; font-size: 9px; cursor: pointer; text-transform: uppercase; letter-spacing: .4px; }

    .inline-form { display: inline; }
    .row-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .row-actions form { display: inline; }
    .row-actions button { background: #faf9f5; border: 1px solid #d8d5ce; padding: 6px 10px; font-size: 10px; cursor: pointer; text-transform: uppercase; letter-spacing: .4px; }
    .row-actions button.danger { border-color: #b66; color: #800; }
    .row-actions a { background: #faf9f5; border: 1px solid #d8d5ce; padding: 6px 10px; font-size: 10px; text-transform: uppercase; letter-spacing: .4px; }

    .empty-note { padding: 24px; text-align: center; color: #777; font-size: 13px; }
    .current-image { margin-top: 6px; font-size: 11px; color: #666; }
    .current-image img { display: block; max-width: 180px; margin-top: 6px; border: 1px solid #d8d5ce; }

    @media (max-width: 980px) {
      .section-grid { grid-template-columns: 1fr; }
      .section { border-right: 0; }
    }
  </style>
@endsection

@section('topbar_left')
      <a href="{{ url('admin/dashboard') }}" class="nav-link">Back to Dashboard</a>
@endsection

@section('topbar_right')
      <a href="{{ url('research') }}" class="nav-link">View Research Page</a>
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
      <h1 class="headline">Research / Blog Articles</h1>
      <p class="subcopy">
        Create and manage articles shown on the public research page. Upload a main image, write the article content, and add gallery images to enrich each post.
      </p>
      <div class="hero-actions">
        <a href="{{ url('admin/dashboard') }}" class="btn-secondary">Back to Dashboard</a>
        <a href="{{ url('admin/dashboard-blogs') }}" class="btn">+ New Article</a>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section-grid">

      <!-- FORM -->
      <div class="section">
        <div class="section-head">{{ $editBlog ? 'Edit Article' : 'New Article' }}</div>
        <div class="section-body">
          <form action="{{ $editBlog ? url('admin/dashboard-blogs/update') : url('admin/dashboard-blogs') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if ($editBlog)
              <input type="hidden" name="id" value="{{ (int) $editBlog['id'] }}">
            @endif

            <div class="form-group">
              <label for="title">Title *</label>
              <input type="text" id="title" name="title" class="form-input" required value="{{ $editBlog['title'] ?? '' }}">
            </div>

            <div class="form-group">
              <label for="subtitle">Subtitle</label>
              <input type="text" id="subtitle" name="subtitle" class="form-input" value="{{ $editBlog['subtitle'] ?? '' }}">
            </div>

            <div class="form-group">
              <label for="author">Author</label>
              <input type="text" id="author" name="author" class="form-input" value="{{ $editBlog['author'] ?? '' }}">
            </div>

            <div class="form-group">
              <label for="content">Content *</label>
              <textarea id="content" name="content" class="form-textarea" required>{{ $editBlog['content'] ?? '' }}</textarea>
              <div class="form-help">Line breaks are preserved on the public page.</div>
            </div>

            <div class="form-group">
              <label for="extra_text">Extra Text (shown below gallery)</label>
              <textarea id="extra_text" name="extra_text" class="form-textarea">{{ $editBlog['extra_text'] ?? '' }}</textarea>
              <div class="form-help">Optional. Displayed under the gallery on the article page.</div>
            </div>

            <div class="form-group">
              <label for="main_image">Main Image</label>
              <input type="file" id="main_image" name="main_image" class="form-file" accept="image/*">
              <div class="form-help">JPG / PNG / WEBP / GIF. {{ $editBlog ? 'Leave empty to keep the current image.' : '' }}</div>
              @if ($editBlog && !empty($editBlog['main_image']))
                <div class="current-image">
                  Current:
                  <img src="{{ asset((string) $editBlog['main_image']) }}" alt="current main image">
                </div>
              @endif
            </div>

            <div class="form-group">
              <label for="gallery">Gallery Images</label>
              <input type="file" id="gallery" name="gallery[]" class="form-file" accept="image/*" multiple>
              <div class="form-help">You can upload multiple images at once. {{ $editBlog ? 'New images will be appended to the existing gallery.' : '' }}</div>
            </div>

            <div style="display:flex; gap:8px; flex-wrap:wrap;">
              <button type="submit" class="btn">{{ $editBlog ? 'Update Article' : 'Create Article' }}</button>
              @if ($editBlog)
                <a href="{{ url('admin/dashboard-blogs') }}" class="btn-secondary" style="height:44px; display:inline-flex; align-items:center; padding:0 18px; border:1px solid #d8d5ce; text-transform:uppercase; font-size:11px; letter-spacing:.6px;">Cancel</a>
              @endif
            </div>
          </form>

          @if ($editBlog && !empty($editGallery))
            <div style="margin-top:24px;">
              <label style="display:block; font-size:11px; text-transform:uppercase; letter-spacing:.6px; margin-bottom:8px; color:#555;">Existing Gallery</label>
              <div class="gallery-grid">
                @foreach ($editGallery as $g)
                  <div class="item">
                    <img src="{{ asset((string) $g['image_url']) }}" alt="gallery">
                    <form method="POST" action="{{ url('admin/dashboard-blogs/delete-gallery') }}" onsubmit="return confirm('Delete this gallery image?');">
                      @csrf
                      <input type="hidden" name="gallery_id" value="{{ (int) $g['id'] }}">
                      <button type="submit">Delete</button>
                    </form>
                  </div>
                @endforeach
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- LIST -->
      <div class="section">
        <div class="section-head">All Articles</div>
        <div class="section-body">
          @if (empty($blogs))
            <div class="empty-note">No articles yet. Use the form on the left to create the first one.</div>
          @else
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Thumb</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($blogs as $b)
                    <tr>
                      <td>
                        @if (!empty($b['main_image']))
                          <img class="thumb-mini" src="{{ asset((string) $b['main_image']) }}" alt="">
                        @else
                          <span class="status draft">No image</span>
                        @endif
                      </td>
                      <td>
                        <strong>{{ $b['title'] }}</strong>
                        @if (!empty($b['subtitle']))
                          <div style="color:#777; font-size:11px;">{{ $b['subtitle'] }}</div>
                        @endif
                      </td>
                      <td>{{ $b['author'] ?? '-' }}</td>
                      <td>
                        <span class="status live">Active</span>
                      </td>
                      <td>{{ (string) ($b['created_at'] ?? '') }}</td>
                      <td>
                        <div class="row-actions">
                          <a href="{{ url('admin/dashboard-blogs') }}?edit={{ (int) $b['id'] }}">Edit</a>
                          <form method="POST" action="{{ url('admin/dashboard-blogs/delete') }}" onsubmit="return confirm('Delete this article and all its gallery images?');">
                            @csrf
                            <input type="hidden" name="id" value="{{ (int) $b['id'] }}">
                            <button type="submit" class="danger">Delete</button>
                          </form>
                          <a href="{{ url('research') }}?id={{ (int) $b['id'] }}" target="_blank">View</a>
                        </div>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>

    </section>
  </main>
@endsection
