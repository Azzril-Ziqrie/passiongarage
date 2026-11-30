{{-- Tile kategori. Variabel: $tiles (BuildCategoryTiles: [label, href, image]). (dulu includes/partials/home_tiles.php) --}}
<nav class="tiles" aria-label="Browse">
  @foreach ($tiles as $tile)
  <a class="tile" href="{{ $tile['href'] }}">
    <img src="{{ $tile['image'] }}" alt="" loading="lazy" decoding="async">
    <span>{{ $tile['label'] }}</span>
  </a>
  @endforeach
</nav>
