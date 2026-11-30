{{--
  Panel analytics (popular content, purchase funnel, visitors by country). (dulu admin/_analytics_panels.php)
  Dipakai /admin/dashboard dan /admin/dashboard-analytics. Variabel: $report dari App\Actions\Analytics\BuildAnalyticsReport.
--}}
@php
    $anFunnel = $report['funnel'];
    $anTop    = max(1, (int) ($anFunnel[0]['count'] ?? 0));
@endphp
<div class="an-grid">
  <div class="an-card an-card--wide">
    <h3>Purchase funnel</h3>
    <div class="an-funnel">
      @foreach ($anFunnel as $i => $step)
        @php
            $pct  = $i > 0 && $anFunnel[$i - 1]['count'] > 0 ? round($step['count'] / $anFunnel[$i - 1]['count'] * 100) : 0;
            $fill = min(100, $step['count'] / $anTop * 100);
        @endphp
        <div class="an-col">
          <div class="an-num">{{ number_format($step['count']) }}</div>
          <div class="an-track"><i style="height:{{ round($fill, 1) }}%"></i></div>
          @if ($i > 0)<span class="an-pct">{{ $pct }}%</span>@endif
          <div class="an-name">{{ $step['label'] }}</div>
        </div>
      @endforeach
    </div>
    <p class="an-note">Percentages are from the previous step. Purchased counts paid orders.</p>
  </div>

  <div class="an-card">
    <h3>Popular content</h3>
    @if (!$report['popular'])
      <p class="an-empty">No visits recorded yet.</p>
    @else
      @php $max = max(1, (int) $report['popular'][0]['views']); @endphp
      <div class="an-bars">
        @foreach ($report['popular'] as $row)
          <div>
            <div class="an-label"><span>{{ $row['label'] }}</span><span>{{ number_format((int) $row['views']) }}</span></div>
            <div class="an-bar"><i style="width:{{ round($row['views'] / $max * 100, 1) }}%"></i></div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="an-card">
    <h3>Visitors by country</h3>
    @if (!$report['countries'])
      <p class="an-empty">No visits recorded yet.</p>
    @else
      @php $max = max(1, (int) $report['countries'][0]['visitors']); @endphp
      <div class="an-bars">
        @foreach ($report['countries'] as $row)
          <div>
            <div class="an-label"><span>{{ trim(\App\Support\CountryDisplay::flag((string) $row['code']) . ' ' . \App\Support\CountryDisplay::name((string) $row['code'])) }}</span><span>{{ number_format((int) $row['visitors']) }}</span></div>
            <div class="an-bar"><i style="width:{{ round($row['visitors'] / $max * 100, 1) }}%"></i></div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
