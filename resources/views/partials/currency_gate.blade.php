{{-- Pop-up pilih mata uang (tampilan saja; tagihan tetap USD). Variabel: $gate = CurrencyService::gateModel().
     Bottom sheet di ponsel, panel di tengah di layar lebar. Nama mata uang diisi home.js (Intl.DisplayNames). --}}
@php $suggest = $gate['suggest']; @endphp
<div id="currencyGate" role="dialog" aria-modal="true" aria-labelledby="cgTitle">
  <div class="cg-sheet" tabindex="-1" id="cgDialog">
    <div class="cg-head">
      <img src="{{ asset(Brand::LOGO) }}" alt="{{ Brand::NAME }}">
      <a class="cg-opt cg-close" href="{{ url('set-currency') }}?to=USD" aria-label="Close and keep US dollars">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg>
      </a>
    </div>

    <h2 class="cg-title" id="cgTitle">{{ $suggest ? 'Shopping from '.$suggest['country'].'?' : 'Choose your currency' }}</h2>
    <p class="cg-sub">Prices shown are estimates. QRIS and bank transfer are charged in IDR, PayPal in USD.</p>

    <div class="cg-tiles">
      @if ($suggest)
        <a class="cg-opt cg-tile cg-rec" href="{{ url('set-currency') }}?to={{ urlencode($suggest['currency']) }}">
          <span class="cg-code">{{ $suggest['currency'] }}</span>
          <span class="cg-name" data-currency="{{ $suggest['currency'] }}">{{ $suggest['currency'] }}</span>
          <span class="cg-rate">$1 ≈ {{ number_format($suggest['rate'], $suggest['rate'] >= 100 ? 0 : 2, '.', ',') }}</span>
        </a>
      @endif
      <a class="cg-opt cg-tile" href="{{ url('set-currency') }}?to=USD">
        <span class="cg-code">USD</span>
        <span class="cg-name">US Dollar</span>
        <span class="cg-rate">Store currency</span>
      </a>
    </div>

    @if ($gate['options'])
      <div class="cg-more">
        <select id="cgOther" aria-label="Other currency">
          <option value="">Other currency</option>
          @foreach ($gate['options'] as $code)
            <option value="{{ $code }}">{{ $code }}</option>
          @endforeach
        </select>
      </div>
    @endif
  </div>
</div>
