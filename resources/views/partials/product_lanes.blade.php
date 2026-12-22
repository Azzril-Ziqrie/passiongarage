{{-- Produk beranda: desktop = grid biasa (urutan asli lewat `order`), mobile = 3 baris yang masing-masing digeser sendiri. Variabel: $items. --}}
@php $lanes = [[], [], []]; foreach (array_values($items) as $i => $p) { $lanes[$i % 3][] = [$i, $p]; } @endphp
<div class="product-grid product-grid--lanes">
  @foreach ($lanes as $lane)
    @if ($lane)
    <div class="product-lane">
      @foreach ($lane as [$i, $p])
        <div class="product-cell" style="order:{{ $i }}">{!! renderProductCard($p) !!}</div>
      @endforeach
    </div>
    @endif
  @endforeach
</div>
