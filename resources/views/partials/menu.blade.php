{{-- Panel menu kiri. Variabel dari layouts.app: $ctx (search, category, searchAction, categoryBase, categories). (dulu includes/partials/menu.php) --}}
<aside class="panel menu-panel" id="menuPanel" aria-label="Main menu">
  <div class="panel-head">
    <button type="button" class="panel-close menu-close" id="closeMenu" aria-label="Close menu"></button>
  </div>
  <div class="menu-body">
    {{-- sama dengan navbar desktop: Shop all + kategori yang ditandai 'Show in navbar' di dashboard --}}
    <nav class="menu-nav">
      <a href="{{ url('shop') }}">Shop all</a>
      @foreach ($ctx['categories'] as $section)
        @continue(empty($section['nav_section']))
        @php $below = \App\Support\CategoryTree::descendants($ctx['categories'], (int) $section['id']); @endphp
        @if ($below)
          <div class="dropdown">
            <button type="button" class="dropdown-toggle" aria-expanded="false">{{ $section['name'] }}</button>
            <div class="dropdown-menu">
              <a href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $section['slug']) }}">Shop all</a>
              @foreach ($below as $cat)
                <a href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $cat['slug']) }}" style="padding-left:{{ $cat['depth'] * 16 }}px">{{ sentenceCase((string) $cat['name']) }}</a>
              @endforeach
            </div>
          </div>
        @else
          <a href="{{ $ctx['categoryBase'] }}?category={{ urlencode((string) $section['slug']) }}">{{ $section['name'] }}</a>
        @endif
      @endforeach
    </nav>
  </div>
</aside>
