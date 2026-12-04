{{-- Satu form announcement bar. Variabel: $bar (kunci AnnouncementRules::BARS), $heading, $a (pengaturan). --}}
    <section class="section">
      <div class="section-head"><span>{{ $heading }}</span></div>
      <div class="section-body">
        <form method="POST" action="{{ url('admin/dashboard-announcement') }}">
          @csrf
          <input type="hidden" name="bar" value="{{ $bar }}">

          <div class="form-grid">
            <div class="form-group full form-row-check">
              <input type="checkbox" name="enabled" id="enabled-{{ $bar }}" value="1" {{ $a['enabled'] ? 'checked' : '' }}>
              <label for="enabled-{{ $bar }}" style="margin:0;">Show the announcement bar</label>
            </div>

            <div class="form-group full">
              <label for="messages-{{ $bar }}">Messages (one per line, up to 10)</label>
              <textarea name="messages" id="messages-{{ $bar }}" class="form-textarea" rows="5" maxlength="2000" placeholder="Free shipping on orders over $100">{{ implode("\n", $a['messages']) }}</textarea>
              <p class="form-help">Each line is max 160 characters.</p>
            </div>

            <div class="form-group">
              <label for="animation-{{ $bar }}">Text animation</label>
              <select name="animation" id="animation-{{ $bar }}" class="form-input">
                @foreach (\App\Support\AnnouncementRules::ANIMATIONS as $value => $label)
                  <option value="{{ $value }}" {{ $a['animation'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group">
              <label for="speed-{{ $bar }}">Speed (seconds)</label>
              <input type="number" name="speed" id="speed-{{ $bar }}" class="form-input" min="2" max="120" value="{{ (int) $a['speed'] }}">
              <p class="form-help">Ticker: seconds for one full pass (higher = slower). Slide / fade / drift: seconds each message holds still before the next one.</p>
            </div>

            <div class="form-group full">
              <label for="link-{{ $bar }}">Link (optional)</label>
              <input type="text" name="link" id="link-{{ $bar }}" class="form-input" maxlength="500" value="{{ $a['link'] }}" placeholder="shop.php or https://…">
              <p class="form-help">Makes every message clickable.</p>
            </div>
          </div>

          <div class="hero-actions"><button type="submit" class="btn">Save</button></div>
        </form>
      </div>
    </section>
