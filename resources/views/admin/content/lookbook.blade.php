{{-- /admin/lookbook (dulu admin/lookbook.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Lookbook Manager',
]])

@section('styles')
  <style>
    * { box-sizing: border-box; }
    body { font-family: Arial, sans-serif; background: #fff; color: #111; margin: 0; padding: 0; }
    .topbar { height: 74px; display: flex; align-items: center; justify-content: space-between; padding: 0 22px; border-bottom: 1px solid #d8d5ce; }
    .logo img { height: 36px; }
    .wrap { max-width: 1440px; margin: 0 auto; border: 1px solid #d8d5ce; }
    .hero { padding: 22px 20px; border-bottom: 1px solid #d8d5ce; }
    .btn { height: 44px; background: #111; color: #fff; padding: 0 18px; border: none; cursor: pointer; text-transform: uppercase; font-size: 11px; }
    .btn-sm { height: 34px; padding: 0 14px; font-size: 10px; }
    .section-grid { display: grid; grid-template-columns: 1fr 2fr; }
    .section { border-right: 1px solid #d8d5ce; border-bottom: 1px solid #d8d5ce; }
    .section-head { padding: 18px 20px; background: #faf9f5; text-transform: uppercase; font-size: 12px; border-bottom: 1px solid #d8d5ce; }
    .section-body { padding: 20px; }
    .form-group { margin-bottom: 15px; }
    .form-group small { display: block; margin-top: 4px; color: #888; font-size: 11px; text-transform: none; }
    .form-input { width: 100%; padding: 10px; border: 1px solid #d8d5ce; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; font-size: 13px; }
    .thumb-mini { width: 50px; height: 60px; object-fit: cover; }
    .alert { padding: 10px; background: #eee; margin-bottom: 10px; font-size: 12px; }
    .year-title-row { display: flex; gap: 8px; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee; }
    .year-title-row .yr { width: 60px; font-weight: bold; font-size: 13px; }
    .year-title-row input { flex: 1; padding: 8px; border: 1px solid #d8d5ce; font-size: 12px; }
  </style>
@endsection

@section('topbar')
  <header class="topbar">
    <a href="{{ url('admin/dashboard') }}" class="logo"><span class="brand"><span class="brand__name">{{ \App\Support\Brand::NAME }}</span></span></a>
    <span>Lookbook Manager</span>
  </header>
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <h1>Lookbook Manager</h1>
      <p>Kelola foto lookbook tahunan. Judul di bawah ini berlaku untuk satu tahun (bukan per foto), dan akan tampil di bawah tahun pada halaman lookbook.</p>
    </section>
      @if ($message)<div class="alert" style="margin:16px 20px 0;">{{ $message }}</div>@endif
      @if ($error)<div class="alert" style="margin:16px 20px 0;">{{ $error }}</div>@endif

      <section class="section-grid">
        <div class="section">
          <div class="section-head">Upload Photos</div>
          <div class="section-body">
            <form action="{{ url('admin/lookbook') }}" method="POST" enctype="multipart/form-data">
              @csrf
              <div class="form-group">
                <label>Year</label>
                <input type="number" name="year" class="form-input" value="{{ $currentYear }}" required>
              </div>
              <div class="form-group">
                <label>Judul Tahun (Year Title)</label>
                <input type="text" name="year_title" class="form-input" placeholder="mis. Summer Collection 2026">
                <small>Judul ini berlaku untuk seluruh tahun yang dipilih, akan tampil di bawah tahun di halaman lookbook. Kosongkan jika tidak ingin mengubah judul yang sudah ada.</small>
              </div>
              <div class="form-group">
                <label>Photos</label>
                <input type="file" name="photos[]" multiple required>
              </div>
              <button type="submit" class="btn">Upload</button>
            </form>
          </div>
        </div>

        <div class="section">
          <div class="section-head">Photo List</div>
          <div class="section-body">
            <table>
              <thead>
                <tr>
                  <th>Thumb</th>
                  <th>Year</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($photos as $photo)
                <tr>
                  <td><img class="thumb-mini" src="{{ asset((string) $photo['photo_path']) }}"></td>
                  <td>{{ (int) $photo['year'] }}</td>
                  <td>{{ $photo['is_active'] ? 'Active' : 'Hidden' }}</td>
                  <td>
                    <form method="POST" action="{{ url('admin/lookbook/toggle') }}" style="display:inline;">
                      @csrf
                      <input type="hidden" name="photo_id" value="{{ (int) $photo['id'] }}">
                      <button type="submit">Toggle</button>
                    </form>
                    <form method="POST" action="{{ url('admin/lookbook/delete') }}" style="display:inline;" onsubmit="return confirm('Delete?');">
                      @csrf
                      <input type="hidden" name="photo_id" value="{{ (int) $photo['id'] }}">
                      <button type="submit">Delete</button>
                    </form>
                  </td>
                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </section>

      @if ($yearSummary)
      <section class="section" style="border-right:none;">
        <div class="section-head">Judul Tahun (Year Titles)</div>
        <div class="section-body">
          @foreach ($yearSummary as $ys)
            @php $yr = (int) $ys['year']; @endphp
            <form method="POST" action="{{ url('admin/lookbook/year-title') }}" class="year-title-row">
              @csrf
              <input type="hidden" name="year" value="{{ $yr }}">
              <span class="yr">{{ $yr }}</span>
              <input type="text" name="year_title" value="{{ $yearTitles[$yr] ?? '' }}" placeholder="Judul untuk tahun {{ $yr }}">
              <button type="submit" class="btn btn-sm">Save</button>
            </form>
          @endforeach
        </div>
      </section>
      @endif
  </main>
@endsection
