{{-- /admin/dashboard-announcement (dulu admin/dashboard-announcement.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Announcement Bar',
    'label' => 'Announcement',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Announcement Bar</h1>
        <p class="subcopy">
          A thin bar pinned to the very top of the homepage, above the navigation.
          Write one message per line and pick how the text moves.
        </p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>{{ $a['enabled'] && $a['messages'] ? 'Live' : 'Hidden' }}</strong><br>
          {{ count($a['messages']) }} message{{ count($a['messages']) === 1 ? '' : 's' }}
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section">
      <div class="section-head"><span>Settings</span></div>
      <div class="section-body">
        <form method="POST" action="{{ url('admin/dashboard-announcement') }}">
          @csrf

          <div class="form-grid">
            <div class="form-group full form-row-check">
              <input type="checkbox" name="enabled" id="enabled" value="1" {{ $a['enabled'] ? 'checked' : '' }}>
              <label for="enabled" style="margin:0;">Show the announcement bar</label>
            </div>

            <div class="form-group full">
              <label for="messages">Messages (one per line, up to 10)</label>
              <textarea name="messages" id="messages" class="form-textarea" rows="5" maxlength="2000" placeholder="Free shipping on orders over $100">{{ implode("\n", $a['messages']) }}</textarea>
              <p class="form-help">Each line is max 160 characters.</p>
            </div>

            <div class="form-group">
              <label for="animation">Text animation</label>
              <select name="animation" id="animation" class="form-input">
                @foreach (\App\Support\AnnouncementRules::ANIMATIONS as $value => $label)
                  <option value="{{ $value }}" {{ $a['animation'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label for="speed">Speed (seconds)</label>
              <input type="number" name="speed" id="speed" class="form-input" min="2" max="120" value="{{ (int) $a['speed'] }}">
              <p class="form-help">Ticker: seconds for one full pass (higher = slower). Slide / fade / drift: seconds each message holds still before the next one.</p>
            </div>

            <div class="form-group full">
              <label for="link">Link (optional)</label>
              <input type="text" name="link" id="link" class="form-input" maxlength="500" value="{{ $a['link'] }}" placeholder="shop.php or https://…">
              <p class="form-help">Makes every message clickable.</p>
            </div>
          </div>

          <div class="hero-actions"><button type="submit" class="btn">Save</button></div>
        </form>
      </div>
    </section>
  </main>
@endsection
