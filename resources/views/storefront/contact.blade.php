{{-- Contact Us (dulu contact.php). --}}
@extends('layouts.app', ['layout' => [
    'title'        => 'Contact Us',
    'description'  => 'Get in touch with ' . Brand::NAME . ' about an order, sizing or anything else.',
    'css'          => ['assets/css/pages.css'],
    'bodyClass'    => 'page-contact',
    'searchAction' => url('shop'),
]])

@section('content')
  <main class="page-main">
    <article class="doc-body">
      <header class="doc-head reveal">
        <p class="doc-eyebrow">Contact</p>
        <h1 class="doc-title">Contact Us</h1>
      </header>

      <p class="doc-text reveal">Got a question about an order, a size, or a piece you’re hunting for? Want to work with us? Email us, message us on WhatsApp or send a message on Instagram.</p>
      @if (Brand::EMAIL !== '')
      <p class="doc-text reveal">Email<br><a href="mailto:{{ Brand::EMAIL }}">{{ Brand::EMAIL }}</a></p>
      @endif
      @if (Brand::WHATSAPP !== '')
      <p class="doc-text reveal">WhatsApp<br><a href="{{ Brand::WHATSAPP }}" target="_blank" rel="noopener">0813-2397-5588</a></p>
      @endif
      @if (Brand::INSTAGRAM !== '')
      <p class="doc-text reveal">Instagram<br><a href="{{ Brand::INSTAGRAM }}" target="_blank" rel="noopener">@@passiongarage</a></p>
      @endif
    </article>
  </main>
@endsection
