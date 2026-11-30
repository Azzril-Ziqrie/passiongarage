{{-- /admin/dashboard-site-lock (dulu admin/dashboard-site-lock.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Site Lock',
    'label' => 'Site lock',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Site Lock</h1>
        <p class="subcopy">
          While the lock is on, every storefront page shows the maintenance screen (logo over the video)
          and asks for a password. Turn it off to open the shop to the public.
        </p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>{{ $lock['enabled'] ? 'Locked' : 'Open to the public' }}</strong><br>
          Password: {{ $lock['hash'] === '' ? 'default (“' . \App\Support\SiteLockRules::DEFAULT_PASSWORD . '”)' : 'custom' }}
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section">
      <div class="section-head"><span>Settings</span></div>
      <div class="section-body">
        <form method="POST" action="{{ url('admin/dashboard-site-lock') }}" autocomplete="off">
          @csrf

          <div class="form-grid">
            <div class="form-group full form-row-check">
              <input type="checkbox" name="enabled" id="enabled" value="1" {{ $lock['enabled'] ? 'checked' : '' }}>
              <label for="enabled" style="margin:0;">Lock the website (maintenance mode)</label>
            </div>

            <div class="form-group full">
              <label for="lock_message">Text under the logo</label>
              <input type="text" name="lock_message" id="lock_message" class="form-input" maxlength="120" value="{{ $lock['message'] }}" placeholder="{{ \App\Support\SiteLockRules::DEFAULT_MESSAGE }}">
              <p class="form-help">Leave empty to show only the logo and the password field.</p>
            </div>

            <div class="form-group full">
              <label for="new_password">New password (optional)</label>
              <input type="text" name="new_password" id="new_password" class="form-input" maxlength="100" placeholder="Leave empty to keep the current password">
              <p class="form-help">Capital letters and spaces are ignored when visitors type it. Changing it signs out everyone who already entered.</p>
            </div>
          </div>

          <div class="hero-actions"><button type="submit" class="btn">Save</button></div>
        </form>
      </div>
    </section>
  </main>
@endsection
