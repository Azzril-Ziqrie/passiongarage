{{--
  Panel Sales overview. (dulu admin/_sales_panels.php)
  Variabel: $sales dari laporan penjualan (totals/previous/series/monthly/products/countries); $days (0 = sejak awal).
--}}
@php
    $saMoney = static fn (float $v): string => ddFormatMoney($v, 'USD');
    $totals  = $sales['totals'];
    $prev    = $sales['previous'];

    $saDelta = static function (float $now, ?float $before): string {
        if ($before === null) {
            return '';
        }
        if ($before <= 0) {
            return $now > 0 ? '<span class="sa-delta sa-delta--up">New</span>' : '<span class="sa-delta">—</span>';
        }
        $pct = round(($now - $before) / $before * 100);
        $cls = match (true) {
            $pct > 0 => 'up',
            $pct < 0 => 'down',
            default  => '',
        };
        return '<span class="sa-delta' . ($cls !== '' ? " sa-delta--$cls" : '') . '">' . ($pct > 0 ? '+' : '') . $pct . '% vs previous</span>';
    };

    $kpis = [
        ['Revenue',          $saMoney((float) $totals['revenue']), $saDelta((float) $totals['revenue'], isset($prev) ? (float) $prev['revenue'] : null)],
        ['Paid orders',      number_format($totals['orders']),     $saDelta((float) $totals['orders'], isset($prev) ? (float) $prev['orders'] : null)],
        ['Avg. order value', $saMoney((float) $totals['aov']),     $saDelta((float) $totals['aov'], isset($prev) ? (float) $prev['aov'] : null)],
        ['Items sold',       number_format($totals['items']),      $saDelta((float) $totals['items'], isset($prev) ? (float) $prev['items'] : null)],
    ];
    $series = $sales['series'];
    $maxVal = max(1.0, ...array_column($series, 'value'));
    $every  = max(1, (int) ceil(count($series) / 6));
@endphp
<div class="sa-kpis">
  @foreach ($kpis as [$label, $value, $delta])
    <div class="sa-kpi">
      <div class="sa-kpi__label">{{ $label }}</div>
      <div class="sa-kpi__value">{{ $value }}</div>
      {!! $delta !!}
    </div>
  @endforeach
</div>

<div class="an-grid">
  <div class="an-card an-card--wide">
    <h3>Revenue {{ $sales['monthly'] ? 'by month' : 'by day' }}</h3>
    @if ($totals['orders'] === 0)
      <p class="an-empty">No paid orders in this period yet.</p>
    @else
      <div class="sa-axis-max">{{ $saMoney($maxVal) }}</div>
      <div class="sa-chart" role="img" aria-label="Revenue chart">
        @foreach ($series as $point)
          <div class="sa-bar" data-tip="{{ $point['label'] . ' · ' . $saMoney((float) $point['value']) }}"><i style="height:{{ round($point['value'] / $maxVal * 100, 1) }}%"></i></div>
        @endforeach
      </div>
      <div class="sa-axis">
        @foreach ($series as $i => $point)
          @if ($i % $every === 0)<span>{{ $point['label'] }}</span>@endif
        @endforeach
      </div>
    @endif
    <p class="an-note">Revenue counts paid orders only (items + shipping), in USD.</p>
  </div>

  <div class="an-card">
    <h3>Top products</h3>
    @if (!$sales['products'])
      <p class="an-empty">No sales yet.</p>
    @else
      @php $max = max(1.0, (float) reset($sales['products'])['revenue']); @endphp
      <div class="an-bars">
        @foreach ($sales['products'] as $name => $row)
          <div>
            <div class="an-label"><span>{{ $name }} <small>× {{ (int) $row['units'] }}</small></span><span>{{ $saMoney((float) $row['revenue']) }}</span></div>
            <div class="an-bar"><i style="width:{{ round($row['revenue'] / $max * 100, 1) }}%"></i></div>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  <div class="an-card">
    <h3>Sales by country</h3>
    @if (!$sales['countries'])
      <p class="an-empty">No sales yet.</p>
    @else
      @php $max = max(1.0, (float) reset($sales['countries'])['revenue']); @endphp
      <div class="an-bars">
        @foreach ($sales['countries'] as $name => $row)
          <div>
            <div class="an-label"><span>{{ $name }} <small>· {{ (int) $row['orders'] }} order{{ $row['orders'] === 1 ? '' : 's' }}</small></span><span>{{ $saMoney((float) $row['revenue']) }}</span></div>
            <div class="an-bar"><i style="width:{{ round($row['revenue'] / $max * 100, 1) }}%"></i></div>
          </div>
        @endforeach
      </div>
    @endif
  </div>
</div>
