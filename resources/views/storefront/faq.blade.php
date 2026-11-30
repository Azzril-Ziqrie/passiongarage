{{-- FAQ (dulu faq.php) + JSON-LD FAQPage. --}}
@extends('layouts.app', ['layout' => [
    'title'        => 'FAQ',
    'description'  => 'Taxes, contact details and garment care at ' . Brand::NAME . '.',
    'css'          => ['assets/css/pages.css'],
    'jsonLd'       => [[
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => [
            ['@type' => 'Question', 'name' => 'Are taxes included in the price?', 'acceptedAnswer' => ['@type' => 'Answer',
                'text' => 'Our prices exclude tax. You pay any tax or import duty at the rate your country sets.']],
            ['@type' => 'Question', 'name' => 'How do I contact ' . Brand::NAME . '?', 'acceptedAnswer' => ['@type' => 'Answer',
                'text' => 'Email us at ' . Brand::EMAIL . ' or message us on Instagram (' . Brand::INSTAGRAM . '). Questions, feedback and collaboration ideas are all welcome.']],
            ['@type' => 'Question', 'name' => 'How should I wash my ' . Brand::NAME . ' products?', 'acceptedAnswer' => ['@type' => 'Answer',
                'text' => 'Unless the label says otherwise: turn it inside out, machine wash cold, skip the bleach, and tumble dry low or hang it to dry.']],
        ],
    ]],
    'bodyClass'    => 'page-faq',
    'searchAction' => url('shop'),
]])

@section('content')
  <main class="page-main">
    <article class="doc-body">
      <header class="doc-head reveal">
        <h1 class="doc-title">FAQ</h1>
      </header>

      <section class="doc-sec reveal">
        <h2>Taxes</h2>
        <p>Our prices exclude tax. You pay any tax or import duty at the rate your country sets.</p>
      </section>

      <section class="doc-sec reveal">
        <h2>Contact Us</h2>
        <p>Questions, feedback or a collaboration idea? Send us an
          @if (Brand::EMAIL !== '')<a href="mailto:{{ Brand::EMAIL }}">email</a>@else{{ 'email' }}@endif
          or a message on
          @if (Brand::INSTAGRAM !== '')<a href="{{ Brand::INSTAGRAM }}" target="_blank" rel="noopener">Instagram</a>@else{{ 'Instagram' }}@endif.</p>
      </section>

      <section class="doc-sec reveal">
        <h2>Product Care</h2>
        <p>Vintage pieces last longer with gentle care. Unless the label says otherwise:</p>
        <ul>
          <li>Turn it inside out</li>
          <li>Machine wash cold</li>
          <li>Skip the bleach</li>
          <li>Tumble dry low, or hang it to dry</li>
        </ul>
      </section>
    </article>
  </main>
@endsection
