{{-- Community: kartu foto + nama + @username yang bisa digeser, di antara dua blok produk. Diatur dari admin (Homepage Media → Community). --}}
<section class="community" data-slider aria-label="{{ $title ?: 'Community' }}">
  <div class="community-head">
    @if ($title !== '')<h2 class="community-title">{{ $title }}</h2>@endif
    @include('partials.slider_nav', ['what' => 'photos'])
  </div>
  <div class="community-strip" data-strip role="region" aria-label="Community photos" tabindex="0">
    @foreach ($community as $item)
      @php
        $hasLink = !empty($item['link']);
        $tag     = $hasLink ? 'a' : 'div';
      @endphp
    <{{ $tag }} class="community-card"@if ($hasLink) href="{{ $item['link'] }}"@endif>
      @if (\App\Support\MediaFiles::isVideo((string) $item['media']))
      <video src="{{ $item['media'] }}" aria-label="{{ $item['title'] ? 'Photo of ' . $item['title'] : Brand::NAME }}" autoplay muted loop playsinline preload="metadata"></video>
      @else
      <img src="{{ $item['media'] }}" alt="{{ $item['title'] ? 'Photo of ' . $item['title'] : Brand::NAME }}" loading="lazy" decoding="async">
      @endif
      <span class="community-info">
        @if (!empty($item['title']))<span class="community-name">{{ $item['title'] }}</span>@endif
        @if (!empty($item['subtitle']))<span class="community-handle">{{ $item['subtitle'] }}</span>@endif
      </span>
    </{{ $tag }}>
    @endforeach
  </div>
</section>
