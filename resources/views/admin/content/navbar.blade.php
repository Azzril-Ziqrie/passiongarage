{{-- /admin/dashboard-navbar — kategori mana yang jadi menu sendiri di navbar, plus ganti namanya. --}}
@extends('layouts.admin', ['admin' => [
    'title' => 'Navbar',
    'label' => 'Navbar',
]])

@section('styles')
  @include('admin.content.partials.standard-styles')
@endsection

@section('content')
  <main class="wrap">
    <section class="hero">
      <div class="hero-left">
        <div class="eyebrow">{{ \App\Support\Brand::NAME }} Admin</div>
        <h1 class="headline">Navbar</h1>
        <p class="subcopy"><strong>In navbar</strong>: the category gets its own menu in the header, with its sub categories in a dropdown. <strong>In category bar</strong>: the category shows in the bar under the homepage banner (after “Shop all”). <strong>Order</strong>: lower numbers come first (e.g. Merch 1, Vintage 2), among categories at the same level. You can also rename categories here.</p>
      </div>
      <div class="hero-right">
        <div class="eyebrow">Status</div>
        @php $count = count(array_filter($categories, static fn (array $c): bool => $c['nav_section'])); @endphp
        <p class="subcopy" style="margin-top:0;"><strong>{{ $count }}</strong> menu(s) in the navbar.</p>
      </div>
    </section>

    @if ($message)<div class="alert success">{{ $message }}</div>@endif
    @if ($error)<div class="alert error">{{ $error }}</div>@endif

    <section class="section">
      <div class="section-head"><span>Categories</span><span>{{ count($categories) }}</span></div>
      <div class="section-body">
        @if (!$categories)
          <p style="font-size:13px;color:#666;margin:0;">No categories yet. Add one in <a href="{{ url('admin/dashboard-categories') }}">Categories</a>.</p>
        @else
          <form method="POST" action="{{ url('admin/dashboard-navbar') }}">
            @csrf
            <div class="table-wrap">
              <table>
                <thead><tr><th>Order</th><th>In navbar</th><th>In category bar</th><th>Name</th><th>URL slug</th></tr></thead>
                <tbody>
                @foreach ($categories as $cat)
                  <tr>
                    <td><input type="number" name="order[{{ $cat['id'] }}]" class="form-input" value="{{ $cat['sort_order'] }}" min="0" max="99999" aria-label="Order of {{ $cat['name'] }}" style="width:80px;"></td>
                    <td><input type="checkbox" name="nav[{{ $cat['id'] }}]" value="1" aria-label="Show {{ $cat['name'] }} in the navbar" style="width:18px;height:18px;accent-color:#111;" @checked($cat['nav_section'])></td>
                    <td><input type="checkbox" name="bar[{{ $cat['id'] }}]" value="1" aria-label="Show {{ $cat['name'] }} in the category bar" style="width:18px;height:18px;accent-color:#111;" @checked($cat['show_in_bar'])></td>
                    <td style="padding-left:{{ 12 + $cat['depth'] * 20 }}px">
                      {{ $cat['depth'] ? '↳ ' : '' }}<input type="text" name="name[{{ $cat['id'] }}]" class="form-input" value="{{ $cat['name'] }}" maxlength="255" required style="display:inline-block;width:min(280px,100%);">
                    </td>
                    <td>{{ $cat['slug'] }}</td>
                  </tr>
                @endforeach
                </tbody>
              </table>
            </div>
            <p class="form-help">Renaming only changes the text people see. The URL slug stays the same, so existing links keep working.</p>
            <div class="hero-actions"><button type="submit" class="btn">Save navbar</button></div>
          </form>
        @endif
      </div>
    </section>
  </main>
@endsection
