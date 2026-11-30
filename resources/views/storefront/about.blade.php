{{-- About (dulu about.php). Baris pertama Brand::aboutCopy() = judul; sisanya paragraf. --}}
@extends('layouts.app', ['layout' => [
    'title'        => 'About',
    'description'  => $copy[0] ?? (Brand::NAME . ' — ' . Brand::TAGLINE),
    'css'          => ['assets/css/pages.css'],
    'bodyClass'    => 'page-about',
    'searchAction' => url('shop'),
]])

@section('content')
  <main class="page-main">
    <article class="doc-body">
      <header class="doc-head reveal">
        <p class="doc-eyebrow">About</p>
        <p class="doc-est">Est. {{ Brand::EST }}</p>
        <h1 class="doc-title">{{ $headline }}</h1>
      </header>

      @foreach ($copy as $line)
        <p class="doc-text reveal">{{ $line }}</p>
      @endforeach
    </article>
  </main>
@endsection
