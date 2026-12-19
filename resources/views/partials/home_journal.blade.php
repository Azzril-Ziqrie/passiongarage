{{-- Journal: deretan foto 16:9 rata kiri yang bisa digeser ke kanan; diatur dari admin (Homepage Media → Journal). Variabel: $journal (FetchHomeMedia 'journal'). (dulu includes/partials/home_journal.php) --}}
<section class="journal" aria-label="Journal">
  <div class="journal-strip" role="region" aria-label="Journal photos" tabindex="0">
    @foreach ($journal as $item)
      @php
        $hasLink = !empty($item['link']);
        $tag     = $hasLink ? 'a' : 'div';
      @endphp
    <{{ $tag }} class="journal-card"@if ($hasLink) href="{{ $item['link'] }}"@endif>
      @if (\App\Support\MediaFiles::isVideo((string) $item['media']))
      <video src="{{ $item['media'] }}" aria-label="{{ $item['title'] ?: Brand::NAME }}" autoplay muted loop playsinline preload="metadata"></video>
      @else
      <img src="{{ $item['media'] }}" alt="{{ $item['title'] ?: Brand::NAME }}" loading="lazy" decoding="async">
      @endif
      @if (\App\Support\HomeMediaRenderer::JOURNAL_SHOW_TEXT)
      @if (!empty($item['title']))<span class="journal-card__title">{{ $item['title'] }}</span>@endif
      @if (!empty($item['subtitle']))<span class="journal-card__sub">{{ $item['subtitle'] }}</span>@endif
      @if ($hasLink)<span class="journal-card__more link-u">Read more</span>@endif
      @endif
    </{{ $tag }}>
    @endforeach
  </div>
</section>
