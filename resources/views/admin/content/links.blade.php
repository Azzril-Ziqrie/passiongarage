{{-- /admin/dashboard-links — pengaturan halaman /links. --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Links Page',
    'label' => 'Links page',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
  <style>
    .links-layout { display: grid; grid-template-columns: minmax(0, 1fr) 390px; }
    .links-preview { border-left: 1px solid #d8d5ce; padding: 20px; position: sticky; top: 74px; align-self: start; text-align: center; }
    .links-preview iframe { width: 100%; max-width: 350px; height: 640px; border: 1px solid #d8d5ce; border-radius: 28px; margin-top: 12px; }
    .link-row { display: grid; grid-template-columns: 1fr 1.6fr auto; gap: 8px; align-items: center; padding: 12px 0; border-bottom: 1px solid #e8e6df; }
    .link-tools { display: flex; gap: 6px; align-items: center; }
    .link-tools button { min-width: 36px; height: 36px; border: 1px solid #d8d5ce; background: #fff; cursor: pointer; }
    .link-tools label { display: flex; align-items: center; gap: 5px; font-size: 12px; margin-right: 6px; }
    .swatches { display: flex; flex-wrap: wrap; gap: 10px; }
    .swatches label { display: grid; justify-items: center; gap: 4px; cursor: pointer; font-size: 11px; }
    .swatches input { position: absolute; opacity: 0; }
    .swatches span { width: 52px; height: 52px; border-radius: 12px; border: 1px solid #d8d5ce; }
    .swatches input:checked + span { outline: 2px solid #111; outline-offset: 2px; }
    .swatches input:focus-visible + span { outline: 2px dashed #111; outline-offset: 2px; }
    @media (max-width: 1100px) { .links-layout { grid-template-columns: 1fr; } .links-preview { position: static; border-left: 0; } }
    @media (max-width: 640px) { .link-row { grid-template-columns: 1fr; } }
  </style>
@endsection

@section('content')
  <main class="wrap">
    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <div class="links-layout">
      <form method="POST" action="{{ url('admin/dashboard-links') }}" enctype="multipart/form-data" autocomplete="off">
        @csrf

        <section class="section">
          <div class="section-head"><span>Page</span></div>
          <div class="section-body">
            <div class="form-group form-row-check">
              <input type="checkbox" name="enabled" id="enabled" value="1" @checked($page['enabled'])>
              <label for="enabled" style="margin:0;">Show the links page to visitors</label>
            </div>
            <div class="form-group">
              <label for="title">Title</label>
              <input class="form-input" id="title" name="title" maxlength="60" required value="{{ $page['title'] }}">
            </div>
            <div class="form-group">
              <label for="bio">Short description</label>
              <input class="form-input" id="bio" name="bio" maxlength="160" value="{{ $page['bio'] }}">
            </div>
          </div>
        </section>

        <section class="section">
          <div class="section-head"><span>Links</span><button type="button" class="btn-secondary btn-sm" id="addLink">Add link</button></div>
          <div class="section-body">
            <div id="linkRows">
              @foreach ($page['links'] as $i => $link)
                @include('admin.content.partials.link-row', ['i' => $i, 'link' => $link])
              @endforeach
            </div>
            <p class="form-help">Use https://… for other sites, or /shop for a page on this site. Up to {{ \App\Support\LinkPageRules::MAX_LINKS }} links.</p>
          </div>
        </section>

        <section class="section">
          <div class="section-head"><span>Background</span></div>
          <div class="section-body">
            <div class="form-group">
              <label for="background">Type</label>
              <select class="form-input" id="background" name="background">
                @foreach (['video' => 'Banner video', 'preset' => 'Preset', 'color' => 'My own color', 'image' => 'My own photo'] as $value => $label)
                  <option value="{{ $value }}" @selected($page['background'] === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>

            <div class="form-group" data-bg="preset">
              <div class="swatches">
                @foreach (\App\Support\LinkPageRules::PRESETS as $key => [$label, $css])
                  <label><input type="radio" name="preset" value="{{ $key }}" @checked($page['preset'] === $key)><span style="background:{{ $css }}"></span>{{ $label }}</label>
                @endforeach
              </div>
            </div>

            <div class="form-group" data-bg="color">
              <label for="color">Color</label>
              <input type="color" id="color" name="color" value="{{ $page['color'] }}">
            </div>

            <div class="form-group" data-bg="image">
              <label for="image">Photo (JPG, PNG or WEBP, vertical works best)</label>
              <input class="form-file" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
              @if ($page['image'] !== '')<img class="preview-img" src="{{ asset($page['image']) }}" alt="Current background">@endif
            </div>

            <div class="hero-actions">
              <button type="submit" class="btn">Save</button>
              <a class="btn-secondary" href="{{ url('links') }}" target="_blank" rel="noopener">Open page</a>
            </div>
          </div>
        </section>
      </form>

      <aside class="links-preview">
        <div class="eyebrow">Preview (last saved)</div>
        <a href="{{ url('links') }}" target="_blank" rel="noopener">{{ url('links') }}</a>
        <iframe src="{{ url('links') }}" title="Links page preview"></iframe>
      </aside>
    </div>
  </main>

  <template id="linkTemplate">
    @include('admin.content.partials.link-row', ['i' => '__i__', 'link' => ['label' => '', 'url' => '', 'active' => true]])
  </template>
@endsection

@section('scripts')
<script>
(function () {
  var rows = document.getElementById('linkRows');
  var next = rows.children.length;

  document.getElementById('addLink').addEventListener('click', function () {
    if (rows.children.length >= {{ \App\Support\LinkPageRules::MAX_LINKS }}) return;
    rows.insertAdjacentHTML('beforeend', document.getElementById('linkTemplate').innerHTML.replaceAll('__i__', next++));
    rows.lastElementChild.querySelector('input').focus();
  });

  rows.addEventListener('click', function (e) {
    var button = e.target.closest('button[data-move]');
    if (!button) return;
    var row = button.closest('.link-row'), move = button.dataset.move;
    if (move === 'remove') row.remove();
    if (move === 'up' && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
    if (move === 'down' && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
  });

  // Urutan tersimpan mengikuti urutan baris di layar.
  rows.closest('form').addEventListener('submit', function () {
    Array.prototype.forEach.call(rows.children, function (row, i) {
      row.querySelectorAll('[name^="links["]').forEach(function (input) {
        input.name = input.name.replace(/^links\[[^\]]*\]/, 'links[' + i + ']');
      });
    });
  });

  var type = document.getElementById('background');
  function showFields() {
    document.querySelectorAll('[data-bg]').forEach(function (el) { el.hidden = el.dataset.bg !== type.value; });
  }
  type.addEventListener('change', showFields);
  showFields();
})();
</script>
@endsection
