{{-- /admin/dashboard-analytics (dulu admin/dashboard-analytics.php). --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Analytics',
    'label' => 'Analytics',
    'css'   => ['analytics-panels.css'],
]])

@section('styles')
  @include('admin.content.partials.standard-styles', ['extra' => '
    .range { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 18px; }
    .range a { padding: 8px 14px; border: 1px solid #d8d5ce; font-size: 11px; text-transform: uppercase; letter-spacing: .6px; background: #faf9f5; }
    .range a.active { background: #111; border-color: #111; color: #fff; }
'])
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Analytics</h1>
        <p class="subcopy">Who visits the store, what they look at, how far they get, and which countries they come from. Bots are ignored and no IP addresses are stored.</p>
        <nav class="range" aria-label="Date range">
          @foreach ($ranges as $value => $label)
            <a href="{{ url('admin/dashboard-analytics') }}?days={{ $value }}" class="{{ $days === $value ? 'active' : '' }}">{{ $label }}</a>
          @endforeach
        </nav>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Summary</div>
        <p class="subcopy" style="margin-top:0;">
          <strong>Visitors:</strong> {{ number_format($report['visitors']) }}<br>
          <strong>Page views:</strong> {{ number_format($report['pageviews']) }}
        </p>
      </div>
    </section>

    <div style="padding:20px;">@include('admin.content.partials.analytics-panels', ['report' => $report])</div>
  </main>
@endsection
