{{-- Produk beranda: desktop = grid biasa 2 baris (urutan asli lewat `order`, sisanya lewat Shop All), mobile = 3 baris yang masing-masing digeser per 2 produk. Variabel: $items. --}}
@php $lanes = [[], [], []]; foreach (array_values($items) as $i => $p) { $lanes[$i % 3][] = [$i, $p]; } @endphp
<div class="product-grid product-grid--lanes">
  @foreach ($lanes as $lane)
    @if ($lane)
    <div class="product-lane">
      @foreach ($lane as [$i, $p])
        <div class="product-cell{{ $i >= 8 ? ' product-cell--over8' : '' }}{{ $i >= 6 ? ' product-cell--over6' : '' }}" style="order:{{ $i }}">{!! renderProductCard($p) !!}</div>
      @endforeach
    </div>
    @endif
  @endforeach
</div>
