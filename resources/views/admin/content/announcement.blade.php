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
          Three bars on the homepage: one pinned to the very top, one below the hero banner, and one above the “you and passiongarage” section.
          Write one message per line and pick how the text moves.
        </p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        <p class="subcopy" style="margin-top:0;">
          @foreach (['top' => 'Top bar', 'ticker' => 'Below-banner bar', 'community' => 'Community bar'] as $bar => $label)
            {{ $label }}: <strong>{{ $bars[$bar]['enabled'] && $bars[$bar]['messages'] ? 'Live' : 'Hidden' }}</strong><br>
          @endforeach
        </p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    @foreach (['top' => 'Top bar (above the navigation)', 'ticker' => 'Bar below the hero banner', 'community' => 'Bar above “you and passiongarage”'] as $bar => $heading)
      @include('admin.content.partials.announcement-form', ['bar' => $bar, 'heading' => $heading, 'a' => $bars[$bar]])
    @endforeach
  </main>
@endsection
