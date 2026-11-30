{{-- Pop-up pilih mata uang (tampilan saja; tagihan tetap USD). Variabel: $gate = CurrencyService::gateModel(). (dulu includes/partials/currency_gate.php) --}}
@php $suggest = $gate['suggest']; @endphp
<div id="currencyGate" role="dialog" aria-modal="true" aria-labelledby="cgTitle">
  <div class="cg-dialog" tabindex="-1" id="cgDialog">
    <div class="modal-eyebrow"><img src="{{ asset(Brand::LOGO) }}" alt="{{ Brand::NAME }}"></div>
    <h2 class="modal-title" id="cgTitle">Choose your currency</h2>
    <p class="modal-text">
      @if ($suggest)
        <img class="cg-flag" src="https://flagcdn.com/w80/{{ strtolower($suggest['country_code']) }}.png" alt="" width="40" height="30" onerror="this.style.display='none'"><br>
        Are you from <strong>{{ $suggest['country'] }}</strong>? The currency there is <strong>{{ $suggest['currency'] }}</strong>.
        Switch to {{ $suggest['currency'] }}, or stay on USD?
      @else
        Pick the currency you'd like to see prices in.
      @endif
    </p>
    <div class="cg-list">
      @if ($suggest)
        <a class="cg-opt cg-rec" href="{{ url('set-currency') }}?to={{ urlencode($suggest['currency']) }}">
          <span class="cg-badge">SUGGESTED</span>
          <span class="cg-code">Switch to {{ $suggest['currency'] }}</span>
          <span class="cg-name">1 USD ≈ {{ $suggest['currency'] }} {{ number_format($suggest['rate'], $suggest['rate'] >= 100 ? 0 : 2, '.', ',') }}</span>
        </a>
      @endif
      <a class="cg-opt" href="{{ url('set-currency') }}?to=USD">
        <span class="cg-code">{{ $suggest ? 'Stay on USD' : 'USD' }}</span>
        <span class="cg-name">US Dollar</span>
      </a>
    </div>
    @if ($gate['options'])
      <select id="cgOther" aria-label="Other currency">
        <option value="">Other currency…</option>
        @foreach ($gate['options'] as $code)
          <option value="{{ $code }}">{{ $code }}</option>
        @endforeach
      </select>
    @endif
    <p class="cg-note">Prices in other currencies are estimates. You are charged in USD at checkout.</p>
  </div>
</div>
