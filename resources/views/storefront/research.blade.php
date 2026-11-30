{{--
  Research (dulu research.php): daftar artikel, atau satu artikel bila ?id=… cocok.
  Variabel: $article (array|null), $gallery (string[]), $articles (array), $paragraphs (string[]: content lalu extra_text).
--}}
@extends('layouts.app', ['layout' => [
    'title'        => $article ? (string) $article['title'] : 'Research',
    'description'  => 'Notes and research from ' . Brand::NAME . '.',
    'css'          => ['assets/css/pages.css'],
    'bodyClass'    => 'page-research',
    'searchAction' => url('shop'),
]])

@section('content')
  <main class="page-main">
    <article class="doc-body">
      @if ($article)
        <header class="doc-head reveal">
          <p class="doc-eyebrow"><a href="{{ url('research') }}">Research</a></p>
          <h1 class="doc-title">{{ $article['title'] }}</h1>
          @if (!empty($article['subtitle']))<p class="doc-eyebrow">{{ $article['subtitle'] }}</p>@endif
        </header>
        @if (!empty($article['main_image']))
          <p class="doc-text reveal"><img src="{{ $article['main_image'] }}" alt="{{ $article['title'] }}" style="width:100%;height:auto;display:block"></p>
        @endif
        @foreach ($paragraphs as $para)<p class="doc-text reveal">{!! nl2br(e($para)) !!}</p>@endforeach
        @foreach ($gallery as $img)
          <p class="doc-text reveal"><img src="{{ $img }}" alt="" loading="lazy" style="width:100%;height:auto;display:block"></p>
        @endforeach
        @if (!empty($article['author']))<p class="doc-text reveal">{{ $article['author'] }}</p>@endif
      @else
        <header class="doc-head reveal">
          <p class="doc-eyebrow">Research</p>
          <h1 class="doc-title">Notes &amp; Research</h1>
        </header>
        @foreach ($articles as $a)
          <p class="doc-text reveal">
            <a href="{{ url('research') }}?id={{ (int) $a['id'] }}">{{ $a['title'] }}</a>
            @if (!empty($a['subtitle']))<br>{{ $a['subtitle'] }}@endif
          </p>
        @endforeach
        @if (!$articles)<p class="doc-text reveal">Nothing here yet.</p>@endif
      @endif
    </article>
  </main>
@endsection
