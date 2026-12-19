{{-- Halaman detail produk (dulu product.php). Data dari App\Actions\Shop\BuildProductPage. --}}
@extends('layouts.app', ['layout' => [
    'title'          => $product['name'],
    'description'    => $seoDescription,
    'image'          => $metaImage,
    'canonical'      => $productUrl,
    'trackProductId' => (int) $product['id'],
    'jsonLd'         => [$productLd],
    'bodyClass'      => 'page-product',
    'searchAction'   => url('shop'),
]])

@section('head')
<style>
/* ── halaman produk ──────────────────────────────────── */
.pdp{
  --pdp-tile:#f7f7f7;
  --pdp-pad:16px;
  --pdp-spring:cubic-bezier(.2,.9,.25,1.05);
  display:grid;grid-template-columns:minmax(0,7fr) minmax(0,4fr);gap:clamp(32px,5vw,80px);
  max-width:1440px;margin:0 auto;padding:0 var(--gutter) clamp(56px,8vw,112px);align-items:start;
}

/* galeri: tile abu penuh, foto bertumpuk di desktop */
.pdp-gallery{display:grid;gap:4px;position:relative}
.pdp-slide{background:var(--pdp-tile);margin:0}
.pdp-slide img{width:100%;height:auto;display:block;mix-blend-mode:multiply;cursor:zoom-in}
.pdp-progress{display:none}

/* info: teks tenang, huruf kapital kecil, tanpa kotak */
.pdp-info{position:sticky;top:calc(var(--nav-h) + 24px);max-width:440px;padding:8px 0 0}
.pdp-title{margin:0 0 6px;font-size:13px;font-weight:400;text-transform:uppercase;letter-spacing:.05em;line-height:1.4}
.pdp-price{display:flex;align-items:baseline;gap:10px;font-size:13px;letter-spacing:.03em;font-variant-numeric:tabular-nums}
.pdp-price .was{color:var(--mute);text-decoration:line-through}

.pdp-field{margin-top:36px}
.pdp-label{display:block;margin-bottom:12px;font-size:12px;letter-spacing:.03em;color:var(--ink-2)}
.pdp-label b{color:var(--ink);font-weight:400}

/* warna: bulatan kecil, yang dipilih diberi cincin */
.pdp-colors{display:flex;flex-wrap:wrap;gap:10px}
.color-btn{
  position:relative;width:26px;height:26px;padding:0;border-radius:50%;border:0;background:var(--sw,#ddd);cursor:pointer;
  box-shadow:inset 0 0 0 1px rgba(0,0,0,.18);
  transition:transform .12s ease-out,box-shadow .2s ease;-webkit-tap-highlight-color:transparent;
}
.color-btn::after{content:'';position:absolute;inset:-5px;border-radius:50%;border:1px solid transparent;transition:border-color .2s ease}
.color-btn:hover{transform:scale(1.08)}
.color-btn:active{transform:scale(.92)}
.color-btn.active::after{border-color:var(--ink)}
.color-btn:focus-visible{outline:2px solid var(--ink);outline-offset:6px}
.color-btn:disabled{cursor:not-allowed;opacity:.35;transform:none}
.color-btn:disabled::before{content:'';position:absolute;left:50%;top:-3px;width:1px;height:32px;background:var(--ink);transform:rotate(45deg)}
.color-btn--text{width:auto;height:auto;padding:6px 0;border-radius:0;background:none;box-shadow:none;font-size:13px;letter-spacing:.05em;color:var(--mute);border-bottom:1px solid transparent}
.color-btn--text::after{display:none}
.color-btn--text.active{color:var(--ink);border-bottom-color:var(--ink)}

/* ukuran: teks polos, yang dipilih bergaris bawah */
.pdp-sizes{display:flex;flex-wrap:wrap;gap:6px 22px}
.size-btn{
  padding:6px 0;border:0;border-bottom:1px solid transparent;background:none;color:var(--mute);
  font-size:13px;letter-spacing:.05em;cursor:pointer;
  transition:color .18s ease,border-color .18s ease,transform .12s ease-out;
  -webkit-tap-highlight-color:transparent;
}
.size-btn:hover{color:var(--ink)}
.size-btn:active{transform:scale(.94)}
.size-btn.active{color:var(--ink);border-bottom-color:var(--ink)}
.size-btn:focus-visible{outline:2px solid var(--ink);outline-offset:3px}
.pdp-soldout{font-size:12px;letter-spacing:.05em;text-transform:uppercase;color:var(--mute)}
.pdp-soldout{color:#c62828}
#addToCartBtn.is-sold-out{color:#c62828;background:transparent;border-color:#c62828;opacity:1}

.pdp-desc{margin-top:36px;font-size:12.5px;line-height:1.75;letter-spacing:.01em;color:var(--ink)}

/* tombol beli: hitam penuh, sudut tegas */
.pdp-buy{margin-top:32px}
.pdp-buy .btn{
  width:100%;height:46px;border-radius:0;border:1px solid var(--ink);background:var(--ink);color:#fff;
  font-size:12px;font-weight:400;letter-spacing:.1em;text-transform:uppercase;
  transition:transform .12s ease-out,opacity .2s;
}
.pdp-buy .btn:hover:not(:disabled){opacity:.88}
.pdp-buy .btn:active:not(:disabled){transform:scale(.99)}
.pdp-buy .btn:disabled{background:var(--pdp-tile);border-color:var(--pdp-tile);color:var(--mute)}

/* informasi: selalu terbuka, tanpa dropdown */
.pdp-more{margin-top:28px;border-top:1px solid var(--line)}
.pdp-acc{border-bottom:1px solid var(--line)}
.pdp-acc summary{position:relative;display:flex;justify-content:space-between;align-items:center;padding:16px 0;font-size:12px;font-weight:500;letter-spacing:.05em;text-transform:uppercase;cursor:pointer;list-style:none}
.pdp-acc summary::-webkit-details-marker{display:none}
/* ikon +: garis tegak berputar jadi − saat dibuka */
.pdp-acc summary::before,.pdp-acc summary::after{content:'';position:absolute;right:0;top:50%;width:11px;height:1px;background:currentColor;transition:transform .35s ease}
.pdp-acc summary::before{transform:rotate(90deg)}
.pdp-acc.is-open summary::before{transform:rotate(180deg)}
.pdp-acc.is-open summary::after{transform:rotate(180deg)}
.pdp-acc .pdp-body{padding:0 0 18px}
.pdp-body{padding:8px 0 4px;font-size:12px;line-height:1.75;color:var(--ink-2)}
.pdp-body p+p{margin-top:14px}
.pdp-body strong{color:var(--ink);font-weight:500}
.pdp-body a,.pdp-linkbtn{text-decoration:underline;text-underline-offset:3px;color:var(--ink)}
.pdp-linkbtn{font-size:12px}

/* modal size chart & galeri layar penuh */
.pdp-modal{position:fixed;inset:0;z-index:150;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.18);-webkit-backdrop-filter:blur(22px) saturate(140%);backdrop-filter:blur(22px) saturate(140%);opacity:0;visibility:hidden;transition:opacity .3s ease,visibility .3s}
.pdp-modal.active{opacity:1;visibility:visible}
.pdp-chart{position:relative;max-width:min(92vw,720px);max-height:90vh;padding:20px;background:rgba(255,255,255,.55);-webkit-backdrop-filter:blur(30px) saturate(190%);backdrop-filter:blur(30px) saturate(190%);border:1px solid rgba(255,255,255,.6);border-radius:var(--r-lg);box-shadow:0 30px 80px rgba(0,0,0,.22),inset 0 1px 0 rgba(255,255,255,.7)}
.pdp-chart img{max-width:100%;max-height:78vh;margin:0 auto;object-fit:contain}
.pdp-close{position:absolute;top:6px;right:6px;width:44px;height:44px;font-size:24px;font-weight:300;line-height:1;color:var(--ink);z-index:2}
.pdp-fs{padding:0;background:rgba(255,255,255,.5)}
.pdp-fs img{max-width:92%;max-height:86vh;object-fit:contain;mix-blend-mode:multiply}
.pdp-fs-ctrl{position:absolute;left:50%;bottom:24px;transform:translateX(-50%);display:flex;align-items:center;gap:6px;font-size:11px;font-weight:500}
.pdp-fs-ctrl button{width:44px;height:44px;font-size:16px}
.pdp-fs-ctrl span{min-width:44px;text-align:center;color:var(--ink-2)}

/* produk terkait: baris geser dengan kartu berikutnya mengintip (mobile), grid 4 kolom (desktop) */
.pdp-related{max-width:1440px;margin:0 auto;padding:clamp(40px,6vw,72px) 0 clamp(56px,8vw,112px)}
.pdp-related__title{margin:0 0 14px;padding:0 var(--gutter);font-size:12px;font-weight:400;letter-spacing:.05em}
.pdp-related .product-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px;padding:0 var(--gutter)}
.pdp-related .product-card{background:#fff}
.pdp-related .product-tile{aspect-ratio:3/4;background:var(--pdp-tile);border-radius:0}
.pdp-related .product-tile img{object-fit:cover;mix-blend-mode:multiply}
.pdp-related .product-info{padding:12px 4px 4px;gap:2px}
.pdp-related .product-name,.pdp-related .product-price{font-size:12px;font-weight:400;letter-spacing:.02em}

/* mobile: galeri geser, penunjuk berupa garis tipis */
@media(max-width:900px){
  .pdp{grid-template-columns:1fr;gap:0;padding:0 0 64px}
  .pdp-wrap{position:relative}
  .pdp-gallery{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;gap:0;-webkit-overflow-scrolling:touch}
  .pdp-gallery::-webkit-scrollbar{display:none}
  .pdp-slide{flex:0 0 100%;scroll-snap-align:start}
  .pdp-progress{display:block;position:relative;height:1px;margin:14px var(--pdp-pad) 0;background:rgba(0,0,0,.14)}
  .pdp-progress span{position:absolute;left:0;top:-1px;height:3px;background:var(--ink);transition:left .25s var(--pdp-spring)}
  .pdp-info{position:static;max-width:none;padding:44px var(--pdp-pad) 0}
  .pdp-related__title{padding:0 16px}
  .pdp-related .product-grid{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;padding:0}
  .pdp-related .product-grid::-webkit-scrollbar{display:none}
  .pdp-related .product-card{flex:0 0 46%;scroll-snap-align:start}
  .pdp-related .product-info{padding:12px 14px 6px}
}
@media(min-width:901px){.pdp-wrap{display:contents}}
@media(prefers-reduced-motion:reduce){.pdp-modal,.size-btn,.color-btn,.color-btn::after,.pdp-buy .btn,.pdp-progress span{transition:none}}
@media(prefers-reduced-transparency:reduce){.pdp-modal{-webkit-backdrop-filter:none;backdrop-filter:none;background:rgba(0,0,0,.45)}.pdp-chart{background:#fff;-webkit-backdrop-filter:none;backdrop-filter:none}.pdp-fs{background:#fff}}
</style>
@endsection

@section('content')
<main class="page-main">
  <div class="pdp">
    <div class="pdp-wrap">
      <div class="pdp-gallery" id="productImageContainer" aria-label="Product photos">
        {{-- Foto sesuai warna terpilih; kalau warna itu tidak punya foto sendiri, pakai foto umum. --}}
        @foreach ($slides as $slide)
          <figure class="pdp-slide" data-color="{{ $slide['color'] }}"@if (!$slide['show']) hidden @endif>
            <img src="{{ $slide['path'] }}" alt="{{ $product['name'] }}" loading="{{ $slide['eager'] ? 'eager' : 'lazy' }}" decoding="async">
          </figure>
        @endforeach
      </div>
      <div class="pdp-progress" id="imageProgress" aria-hidden="true"><span id="imageIndicator" style="width:100%"></span></div>
    </div>

    <div class="pdp-info">
      <h1 class="pdp-title">{{ $product['name'] }}</h1>

      <div class="pdp-price">
        @if ($hasDiscount)<span class="was">{{ $displayComparePrice }}</span>@endif
        <span>{{ $displayPrice }}</span>
      </div>

      @if ($hasColor)
        <div class="pdp-field"><span class="pdp-label">Color: <b>{{ $product['color'] }}</b></span></div>
      @endif

      @if ($hasColorChoices && !$isSoldOut)
        <div class="pdp-field">
          <span class="pdp-label">Color: <b id="colorLabel">{{ $selectedColor }}</b></span>
          <div class="pdp-colors" id="colorBtnGroup" role="group" aria-label="Select color">
            @foreach ($colors as $c)
              @php $isSelColor = strcasecmp($c['name'], $selectedColor) === 0; @endphp
              <button type="button" class="color-btn{{ $c['hex'] ? '' : ' color-btn--text' }}{{ $isSelColor ? ' active' : '' }}"
                      data-color="{{ $c['name'] }}"
                      @if ($c['hex']) style="--sw:{{ $c['hex'] }}" @endif
                      aria-label="{{ $c['name'] . ($c['available'] ? '' : ' (sold out)') }}"
                      aria-pressed="{{ $isSelColor ? 'true' : 'false' }}"
                      @disabled(!$c['available'])>{{ $c['hex'] ? '' : $c['name'] }}</button>
            @endforeach
          </div>
        </div>
      @endif

      @if ($hasSizeSelector && !$isSoldOut)
        <div class="pdp-field">
          <span class="sr-only">Size</span>
          <div class="pdp-sizes" id="sizeBtnGroup" role="group" aria-label="Select size">
            @foreach ($availableSizes as $size)
              @php
                  $isSelectedOpt = $selectedProductSizeId === (int) $size['product_size_id'];
                  $sizeColor = trim((string) ($size['color_name'] ?? ''));
                  $showSize = !$hasColorChoices || strcasecmp($sizeColor, $selectedColor) === 0;
              @endphp
              <button type="button" class="size-btn{{ $isSelectedOpt ? ' active' : '' }}"
                      data-id="{{ (int) $size['product_size_id'] }}"
                      data-size="{{ $size['name'] }}"
                      data-color="{{ $sizeColor }}"
                      data-stock="{{ (int) $size['stock'] }}"
                      aria-pressed="{{ $isSelectedOpt ? 'true' : 'false' }}"@if (!$showSize) hidden @endif>{{ $size['name'] }}</button>
            @endforeach
          </div>
        </div>
      @elseif ($isSoldOut)
        <div class="pdp-field"><span class="pdp-soldout">Sold out</span></div>
      @endif

      <div class="pdp-buy">
        <button type="button" class="btn btn--solid btn--block{{ $isSoldOut ? ' is-sold-out' : '' }}" id="addToCartBtn" @disabled($isSoldOut)>
          <span class="cart-btn__label">{{ $isSoldOut ? 'Sold out' : 'Add to cart' }}</span>
        </button>
      </div>

      {{-- buka/tutup supaya tidak terlalu panjang; tertutup secara default --}}
      <section class="pdp-more" aria-label="Product information">
        @if (trim((string) $product['description']) !== '' || !empty($product['composition']) || !empty($product['care']))
        <details class="pdp-acc">
          <summary>Description</summary>
          <div class="pdp-body">
            @if (trim((string) $product['description']) !== '')<p>{!! nl2br(e($product['description'])) !!}</p>@endif
            @if (!empty($product['composition']))<p><strong>Materials</strong><br>{{ $product['composition'] }}</p>@endif
            @if (!empty($product['care']))<p>{{ $product['care'] }}</p>@endif
          </div>
        </details>
        @endif
        <details class="pdp-acc">
          <summary>Shipping &amp; returns</summary>
          <div class="pdp-body">
            @if (!empty($product['size_chart_image']))
              <p><button type="button" class="pdp-linkbtn" id="btn-size-chart">Size guide</button></p>
            @endif
            <p>Shipping is calculated at checkout. Orders are prepared within 1–2 working days after payment confirmation. All sales are final, unless the item received is defective or incorrect. <a href="{{ url('shipping') }}">Read full policy</a></p>
          </div>
        </details>
      </section>
    </div>
  </div>

  @if ($relatedProducts)
  <section class="pdp-related" aria-labelledby="relatedTitle">
    <h2 class="pdp-related__title" id="relatedTitle">Related products</h2>
    <div class="product-grid">
      @foreach ($relatedProducts as $related)
        {!! renderProductCard($related) !!}
      @endforeach
    </div>
  </section>
  @endif
</main>

@if (!empty($product['size_chart_image']))
<div id="modal-size-chart" class="pdp-modal" role="dialog" aria-modal="true" aria-label="Size chart">
  <div class="pdp-chart">
    <button type="button" class="pdp-close" id="close-size-chart" aria-label="Close">&times;</button>
    <img src="{{ $product['size_chart_image'] }}" alt="Size chart {{ $product['name'] }}">
  </div>
</div>
@endif

<div id="fullscreenGallery" class="pdp-modal pdp-fs" role="dialog" aria-modal="true" aria-label="Photo gallery">
  <button type="button" class="pdp-close" id="closeGalleryBtn" aria-label="Close gallery">&times;</button>
  <img src="" alt="{{ $product['name'] }}" id="fullscreenGalleryImg">
  <div class="pdp-fs-ctrl" id="fsCtrl">
    <button type="button" id="galleryPrevBtn" aria-label="Previous image">&#8592;</button>
    <span id="galleryIndicator">1 / 1</span>
    <button type="button" id="galleryNextBtn" aria-label="Next image">&#8594;</button>
  </div>
</div>
@endsection

@section('scripts')
<script>
// Accordion Description / Shipping: tinggi dianimasikan supaya buka-tutupnya halus
document.querySelectorAll('.pdp-acc').forEach(function (acc) {
  var summary = acc.querySelector('summary');
  var body = acc.querySelector('.pdp-body');
  var anim = null;
  acc.addEventListener('toggle', function () { acc.classList.toggle('is-open', acc.open); });
  summary.addEventListener('click', function (e) {
    if (!acc.animate || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    e.preventDefault();
    var opening = !acc.classList.contains('is-open');
    var from = acc.offsetHeight; // diambil sebelum cancel supaya klik cepat tidak melompat
    if (anim) anim.cancel();
    acc.open = true;
    var full = acc.offsetHeight;
    var to = opening ? full : full - body.offsetHeight;
    acc.classList.toggle('is-open', opening);
    acc.style.overflow = 'hidden';
    var timing = { duration: 350, easing: 'cubic-bezier(.25,.8,.25,1)' };
    anim = acc.animate({ height: [from + 'px', to + 'px'] }, timing);
    body.animate({ opacity: opening ? [0, 1] : [1, 0] }, timing);
    anim.onfinish = function () {
      acc.open = opening;
      acc.style.overflow = '';
      anim = null;
    };
  });
});
</script>
<script>
(function () {
  'use strict';

  const productId       = {{ (int) $product['id'] }};
  const hasSizeSelector = {{ $hasSizeSelector ? 'true' : 'false' }};

  // Data produk untuk keranjang
  const prodName  = {!! json_encode($product['name']) !!};
  const prodSlug  = {!! json_encode($product['slug']) !!};
  const prodThumb = {!! json_encode($product['thumbnail']) !!};
  const prodPrice = {!! json_encode((float) $basePrice) !!};

  const variants            = {!! json_encode($variantData) !!};
  let selectedColor         = {!! json_encode($selectedColor) !!};
  let selectedSize          = {!! json_encode($selectedSize) !!};
  let selectedProductSizeId = {!! json_encode($selectedProductSizeId) !!};
  let selectedStock         = {!! json_encode($selectedVariant ? (int) $selectedVariant['stock'] : 0) !!};
  const quantity            = 1;

  const cart      = Site.cart;
  const cartItems = cart.items;
  const showToast = Site.showToast;
  const addToCartBtn = document.getElementById('addToCartBtn');

  /* ── pilihan warna & ukuran: tiap kombinasi punya id varian (product_sizes.id) & stok sendiri ────── */
  const sizeBtns  = Array.from(document.querySelectorAll('.size-btn'));
  const colorBtns = Array.from(document.querySelectorAll('.color-btn'));
  const colorLabel = document.getElementById('colorLabel');

  function applyVariant(v) {
    selectedProductSizeId = String(v.id);
    selectedSize  = v.size;
    selectedStock = v.stock;
    sizeBtns.forEach(b => {
      const on = b.dataset.id === String(v.id);
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  }

  colorBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      if (this.disabled) return;
      selectedColor = this.dataset.color;
      colorBtns.forEach(b => { const on = b === this; b.classList.toggle('active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      if (colorLabel) colorLabel.textContent = selectedColor;

      const ofColor = variants.filter(v => v.color.toLowerCase() === selectedColor.toLowerCase());
      sizeBtns.forEach(b => { b.hidden = b.dataset.color.toLowerCase() !== selectedColor.toLowerCase(); });
      // pertahankan ukuran yang sama kalau warna baru punya, kalau tidak pakai ukuran pertama
      const next = ofColor.find(v => v.size === selectedSize) || ofColor[0];
      if (next) applyVariant(next);
      filterGallery(selectedColor);
    });
  });

  sizeBtns.forEach(btn => {
    btn.addEventListener('click', function () {
      const v = variants.find(x => String(x.id) === this.dataset.id);
      if (v) applyVariant(v);
    });
  });

  function hasSelection() { return !hasSizeSelector || Boolean(selectedProductSizeId); }

  /* ── tambah ke keranjang ────── */
  const addLabelEl      = addToCartBtn ? addToCartBtn.querySelector('.cart-btn__label') : null;
  const addLabelDefault = addLabelEl ? addLabelEl.textContent : '';
  let addLabelTimer = null;

  function doAddToCart() {
    if (!hasSelection()) { showToast('Please select an available option first.'); return; }
    if (selectedStock <= 0) { showToast('Stok untuk ukuran ini habis.'); return; }

    const itemName    = prodName + (selectedSize ? ` - ${selectedSize}` : '') + (selectedColor ? ` - ${selectedColor}` : '');
    const existingIdx = cartItems.findIndex(i => i.id === productId && i.name === itemName);

    // validasi stok SEBELUM apa pun dikirim, supaya cart lokal & server tidak beda
    if (existingIdx > -1 && cartItems[existingIdx].qty + quantity > selectedStock) {
      showToast('Stok tersisa hanya ' + selectedStock);
      return;
    }

    // respons instan: cart lokal langsung diperbarui & dibuka, tanpa menunggu jaringan
    if (existingIdx > -1) {
      cartItems[existingIdx].qty += quantity;
    } else {
      cartItems.push({
        id: productId,
        slug: prodSlug,
        size_id: selectedProductSizeId,
        name: itemName,
        thumb: prodThumb,
        price: prodPrice,
        qty: quantity,
        stock: selectedStock,
        currency: 'USD'
      });
    }
    cart.lastAddedName = itemName;
    cart.save();
    cart.render();

    // sinkron ke server di belakang layar (checkout tetap re-sync lewat sync-cart.php)
    const fd = new FormData();
    fd.append('product_id', productId);
    fd.append('quantity', quantity);
    if (selectedProductSizeId) fd.append('product_size_id', selectedProductSizeId);
    fetch('add-to-cart.php', { method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'} }).catch(() => {});

    if (addLabelEl) {
      addLabelEl.textContent = 'Added ✓';
      clearTimeout(addLabelTimer);
      addLabelTimer = setTimeout(() => { addLabelEl.textContent = addLabelDefault; }, 1400);
    }
    Site.openCart();
  }
  if (addToCartBtn) addToCartBtn.addEventListener('click', doAddToCart);

  /* ── size chart ────── */
  const btnSizeChart   = document.getElementById('btn-size-chart');
  const modalSizeChart = document.getElementById('modal-size-chart');
  if (btnSizeChart && modalSizeChart) {
    const closeChart = () => modalSizeChart.classList.remove('active');
    btnSizeChart.addEventListener('click', e => { e.preventDefault(); modalSizeChart.classList.add('active'); });
    document.getElementById('close-size-chart').addEventListener('click', closeChart);
    modalSizeChart.addEventListener('click', e => { if (e.target === modalSizeChart) closeChart(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeChart(); });
  }

  /* ── galeri: foto mengikuti warna terpilih ────── */
  const imageContainer = document.getElementById('productImageContainer');
  const imageIndicator = document.getElementById('imageIndicator');
  const imageProgress  = document.getElementById('imageProgress');
  const fsCtrl         = document.getElementById('fsCtrl');
  const slides         = Array.from(document.querySelectorAll('.pdp-slide'));

  function visibleSlides() { return slides.filter(s => !s.hidden); }

  function refreshGalleryUi() {
    const n = visibleSlides().length;
    if (imageIndicator) { imageIndicator.style.width = (100 / Math.max(n, 1)) + '%'; imageIndicator.style.left = '0%'; }
    if (imageProgress) imageProgress.style.visibility = n > 1 ? '' : 'hidden';
    if (fsCtrl) fsCtrl.style.display = n > 1 ? '' : 'none';
  }

  function filterGallery(color) {
    const c = (color || '').toLowerCase();
    const hasOwn = c !== '' && slides.some(s => s.dataset.color.toLowerCase() === c);
    slides.forEach(s => {
      const sc = s.dataset.color.toLowerCase();
      s.hidden = c === '' ? false : (hasOwn ? sc !== c : sc !== '');
    });
    if (imageContainer) imageContainer.scrollLeft = 0;
    refreshGalleryUi();
  }
  refreshGalleryUi();

  if (imageContainer && imageIndicator) {
    imageContainer.addEventListener('scroll', () => {
      const total   = Math.max(visibleSlides().length, 1);
      const current = Math.min(total, Math.max(1, Math.round(imageContainer.scrollLeft / imageContainer.clientWidth) + 1));
      imageIndicator.style.left = ((current - 1) / total * 100) + '%';
    }, { passive: true });
  }

  /* ── galeri layar penuh ────── */
  let galleryImagesSrc = [];
  const fsGallery = document.getElementById('fullscreenGallery');
  const fsImg     = document.getElementById('fullscreenGalleryImg');
  const fsText    = document.getElementById('galleryIndicator');
  let fsIndex = 0;

  function updateFs() {
    fsImg.src = galleryImagesSrc[fsIndex];
    if (fsText) fsText.textContent = (fsIndex + 1) + ' / ' + galleryImagesSrc.length;
  }
  function openFs(index) {
    galleryImagesSrc = visibleSlides().map(s => s.querySelector('img').getAttribute('src'));
    fsIndex = Math.max(0, index);
    updateFs();
    fsGallery.classList.add('active');
    document.body.classList.add('lock-scroll');
  }
  function closeFs() {
    fsGallery.classList.remove('active');
    document.body.classList.remove('lock-scroll');
  }
  function stepFs(delta) {
    fsIndex = (fsIndex + delta + galleryImagesSrc.length) % galleryImagesSrc.length;
    updateFs();
  }

  slides.forEach(s => s.querySelector('img').addEventListener('click', () => openFs(visibleSlides().indexOf(s))));
  document.getElementById('closeGalleryBtn').addEventListener('click', closeFs);
  const prevBtn = document.getElementById('galleryPrevBtn'), nextBtn = document.getElementById('galleryNextBtn');
  if (prevBtn) prevBtn.addEventListener('click', () => stepFs(-1));
  if (nextBtn) nextBtn.addEventListener('click', () => stepFs(1));
  fsGallery.addEventListener('click', e => { if (e.target === fsGallery) closeFs(); });
  document.addEventListener('keydown', e => {
    if (!fsGallery.classList.contains('active')) return;
    if (e.key === 'Escape') closeFs();
    if (e.key === 'ArrowRight') stepFs(1);
    if (e.key === 'ArrowLeft') stepFs(-1);
  });
})();
</script>
@endsection
