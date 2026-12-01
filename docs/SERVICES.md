# PassionGarage Laravel: helper, service, dan layout bersama

Dokumen ini memetakan **setiap fungsi PHP native lama** (includes/, config/, admin/_auth.php, layout) ke padanannya di Laravel.
Agen yang mem-port halaman memakai dokumen ini. Kalau ada fungsi lama yang tidak tercantum di sini, berarti fungsi itu
didefinisikan di dalam file halaman itu sendiri, dan pemindahannya menjadi tanggung jawab agen halaman tersebut.

---

## 0. Konvensi wajib untuk agen halaman

Konvensinya diambil dari skill `laravel-api` (`.claude/skills/laravel-api`), lalu disesuaikan untuk toko Blade yang memakai database yang sudah ada.

- **Setiap file PHP baru** dimulai dengan `declare(strict_types=1);`, mengikuti PSR-12, dan memberi tipe pada semua parameter serta return.
  Semua kelas `final` (`final readonly` kalau kelasnya tidak menyimpan state). Pakai `match` sebagai ganti ternary bersarang.
  Angka atau string "ajaib" dijadikan konstanta bernama atau entri config.
- **Controller** bersifat invokable dan masing-masing hanya punya satu aksi. Controller dikelompokkan per area:
  `app/Http/Controllers/{Area}/{Nama}Controller.php`, misalnya `Shop/IndexController`, `Admin/Orders/ApprovePaymentController`.
  Isinya tipis: hanya menyerahkan payload ke Action, lalu mengembalikan view, redirect, atau JSON.
- **Setiap form/POST** memakai FormRequest (`app/Http/Requests/{Area}/…Request.php`) yang punya method `payload()`.
  Method itu mengembalikan DTO `final readonly` di `app/Http/Payloads/{Area}/…Payload.php`.
  Controller dan Action tidak membaca `$request` secara langsung.
- **Pekerjaan bisnis** ditaruh di Action `app/Actions/{Domain}/NamaAksi.php`: satu kelas, satu `handle()`.
  `app/Services` hanya untuk koordinator yang lebih besar dan klien API (Currency, Kasera, PayPal, RajaOngkir/Shipping, Mail, AdminAuth).
  Aturan yang murni (tanpa I/O) ada di `app/Support`.
- **Model** hanya untuk akses data, tanpa logika bisnis. `Model::shouldBeStrict()` aktif di luar produksi.
  Karena itu relasi harus di-eager-load (`with()`); lazy loading akan melempar exception saat development.
  Atribut yang tidak di-select juga tidak boleh diakses.
- **Tidak dipakai:** ULID (ID int tetap dipakai karena datanya live), JWT, `/api/v1`, Spatie QueryBuilder.
  **Kompatibilitas menang atas skill.** URL harus sama persis dengan versi lama (tanpa `.php`), dan bentuk JSON yang dibaca
  `public/assets/js/*.js` atau script halaman tidak boleh berubah.
- **ID int** tetap dipakai. Model Eloquent punya `$timestamps = false`; kolom `created_at`/`updated_at` diisi oleh default MySQL.
- **Hasil query**: service dan action di sini mengembalikan **array asosiatif** (bentuk `PDO::FETCH_ASSOC` lama).
  Semua method yang menerima baris juga menerima `array|object` (stdClass atau Model) lewat helper `dd_row()`.
- **Mode SQL strict.** Koneksi MySQL Laravel berjalan dengan `strict => true`, yang mencakup ONLY_FULL_GROUP_BY.
  Versi lama memakai sql_mode bawaan server (tidak strict). Query `GROUP BY` lama yang memilih kolom non-agregat bisa gagal.
  Perbaiki query-nya (contoh ada di `CampaignMailService::recipients()`), atau minta koordinator mematikan `strict`.
- Pemeriksaan skema saat runtime (`tableExists`, `columnExists`, `*EnsureSchema`, `ALTER TABLE …`) **dihapus**,
  karena semua tabel dan kolom sudah dijamin oleh migrasi.

### Routing (milik agen halaman; di sini hanya alat bantunya)

| Kebutuhan | Cara |
|---|---|
| Halaman storefront di balik password gate | `Route::storefront('/shop', Shop\IndexController::class);` Macro ini mendaftarkan GET\|HEAD\|POST plus middleware `site.gate`. POST wajib diterima karena form password gate dikirim ke URL halaman itu sendiri. Halaman lama yang memakai gate: index, about, cart, checkout, contact, faq, lookbook, privacy, product, register, research, shipping, shop, terms. |
| Endpoint POST yang dipanggil JS lama dengan `.php` | `Route::legacyPost('/sync-cart', …)` mendaftarkan `/sync-cart` dan `/sync-cart.php` sekaligus. |
| Halaman admin | Middleware `admin.auth` (alias `admin`). Jangan pasang di `/admin/login` dan `/admin/logout`. |
| GET `*.php` → URL tanpa ekstensi, `/index` → `/` | Otomatis lewat middleware global `LegacyPhpRedirect` (meniru .htaccess lama). `/config/get-*.php` dan `/config/calculate-*.php` dikecualikan, jadi route keduanya harus didaftarkan **dengan** `.php`. |
| CSRF | Daftar `except` ada di `bootstrap/app.php`: kasera-webhook, paypal-*, auth_api, newsletter, sync-cart, add-to-cart, set-currency, config/*, admin/update_sort, admin/payment-* (dengan dan tanpa `.php`). Agen boleh **menambah** entri, tapi jangan menghapus. Form Blade baru memakai `@csrf`. Script `fetch()` di halaman bisa mengambil token dari `<meta name="csrf-token">` (ada di kedua layout) atau menyertakan `_token` di FormData. Perhatikan fetch POST di checkout (`checkout?order=…`, `window.location.href`) dan admin campaign-email. |
| 404 | Versi lama mengalihkan ke `/?notfound=1` (302). Bisa dibuat dengan `Route::fallback`, oleh agen storefront. |

---

## 1. Layout storefront: `resources/views/layouts/app.blade.php`

Layout ini menggantikan `siteHeadOpen()`, `siteBodyOpen()`, `siteBodyClose()`, `siteDocClose()`, `navbar.php`, `footer.php`, `loader.php`, dan semua partial.
Opsi ketiga fungsi lama digabung menjadi **satu array `layout`**, dengan nama kunci yang sama seperti dulu:

```blade
@extends('layouts.app', ['layout' => [
    'title'          => 'Shop',                      // '' / tidak ada → hanya "PassionGarage"
    'description'    => 'Shop PassionGarage — …',
    'image'          => 'assets/images/hero/banner-1.jpg', // og:image; relatif → https://passion-garage.id/…
    'canonical'      => $productUrl,                  // default: Brand::URL + path tanpa query
    'noindex'        => true,                         // + tidak dicatat analytics
    'trackProductId' => $product['id'],               // analytics 'product_view'
    'jsonLd'         => [$productLd],                 // JSON-LD tambahan (Organization+WebSite otomatis)
    'css'            => ['assets/css/shop.css'],      // lewat siteAsset() (?v=mtime)
    'bodyClass'      => 'page-shop',
    'overlay'        => false,                        // navbar transparan
    'searchAction'   => url('shop'),                  // default url('shop')
    'categoryBase'   => url('shop'),                  // default = searchAction; beranda: url('/')
    'search'         => $search, 'category' => $category, // default: query ?search= / ?category=
    'currencyGate'   => app(\App\Services\CurrencyService::class)->gateModel(), // pop-up mata uang (beranda)
    'loader'         => true,                         // loading screen logo (beranda tanpa filter)
    'scripts'        => ['assets/js/home.js'],        // dulu siteBodyClose(['scripts'=>…])
]])

@section('head')            {{-- yang dulu di-echo di antara siteHeadOpen() dan siteBodyOpen(): <style>, <script type="application/ld+json"> --}}
@endsection
@section('before_navbar')   {{-- dulu opsi 'beforeNavbar' (callable): announcement, popup pembayaran --}}
  @include('partials.announcement', ['announce' => $announce])
@endsection
@section('content')
  <main class="page-main">…</main>
@endsection
@section('scripts')         {{-- dulu <script> setelah siteBodyClose(), sebelum siteDocClose(); window.Site tersedia --}}
@endsection
```

Tersedia juga `@push('head')` dan `@push('scripts')`. Data `layout` boleh dikirim dari controller (`view('x', ['layout' => […]])`).

Urutan output sama dengan versi lama:

1. `<head>`: meta, OG/Twitter, canonical, fonts.css, site.css, css halaman, JSON-LD, `window.DD_DISPLAY`/`ddFormatDisplay`, class `js`/`cg-skip`, lalu `head`.
2. Awal `<body>`: loader, currency gate, overlay, toast, menu, cart, account, lalu `before_navbar`, navbar, `content`.
3. Akhir: footer, mini-cart.js, motion.js, site.js, `scripts` halaman, lalu section `scripts`.

Tambahan dibanding versi lama: `<meta name="csrf-token">`. Asset ditulis sebagai URL absolut lewat `asset()`/`siteAsset()`, bukan relatif.
Link internal tidak lagi memakai `.php`: `url('shop')`, `url('/?choose_currency=1')`, `url('set-currency')?to=`, `url('newsletter')`.

Partial (`resources/views/partials/`):

| Lama | Baru | Variabel |
|---|---|---|
| includes/partials/menu.php | `partials.menu` | `$ctx` (diisi layout) |
| includes/partials/cart.php | `partials.cart` | – |
| includes/partials/account.php | `partials.account` | – |
| includes/partials/currency_gate.php | `partials.currency_gate` | `$gate` = `CurrencyService::gateModel()` |
| includes/partials/home_journal.php | `partials.home_journal` | `$journal` = `FetchHomeMedia->handle('journal')` |
| includes/partials/home_tiles.php | `partials.home_tiles` | `$tiles` = `BuildCategoryTiles->handle($products)` |
| navbar.php | `partials.navbar` | `$ctx` |
| footer.php | `partials.footer` | – |
| loader.php | `partials.loader` | – (opsi `'loader' => true`) |
| renderAnnouncement() | `partials.announcement` | `$announce` = `GetAnnouncementForDisplay->handle()` |
| HTML site gate (includes/site_gate.php) | `site-gate` (dirender middleware) | `$siteLock`, `$unlocked`, `$lockError` |

## 2. Layout admin: `resources/views/layouts/admin.blade.php`

Setiap halaman admin lama punya `<style>` inline sendiri, lalu `admin-theme.css` dimuat sesudahnya untuk me-restyle semuanya. Pola itu dipertahankan.
`admin-theme.css` dan `analytics-panels.css` disalin ke `public/admin/`, jadi URL dan `@import "../assets/css/fonts.css"` tetap bekerja.

```blade
@extends('layouts.admin', ['admin' => [
    'title'   => 'Free Shipping',           // <title>Free Shipping — PassionGarage Admin</title>
    'label'   => 'Free shipping',           // teks kanan topbar (<span class="nav-link">)
    'css'     => ['analytics-panels.css'],  // file di public/admin/, otomatis ?v=mtime
    'sidebar' => true,                      // sidebar navigasi + sprite ikon + tombol menu (seperti dashboard)
    'active'  => url('admin/dashboard'),    // link sidebar aktif (default: URL saat ini)
    'pendingOrders' => $totalPendingOrders, // badge Orders (default: hitung otomatis)
    'noindex' => true,
    'bare'    => true,                      // tanpa topbar (halaman login)
    'bodyClass' => '',
]])
@section('styles') <style>…CSS inline halaman lama…</style> @endsection   {{-- dicetak SEBELUM admin-theme.css --}}
@section('topbar_left') <a href="{{ url('admin/dashboard') }}" class="nav-link">Dashboard</a> @endsection  {{-- default: Dashboard + Storefront --}}
@section('topbar_right') <a href="{{ url('admin/dashboard-orders') }}" class="nav-link">Orders</a> @endsection
@section('topbar') …ganti seluruh <header class="topbar">… @endsection
@section('content') <main class="wrap">…</main> @endsection
@section('scripts') <script>…</script> @endsection
```

Topbar default berisi: kiri "Dashboard" dan "Storefront", tengah nama brand yang menaut ke `/admin/dashboard`, kanan `label`.
Kalau `sidebar` aktif, kiri berisi tombol menu dan "Storefront", sedangkan kanan berisi "Logout".
Sidebar diambil dari `App\Support\AdminNavigation::groups()`; link "Change password" (`#change-password`) diberi `id="openChangePassword"`.
Link relatif admin lama (`dashboard.php`, `../index.php`) ditulis ulang menjadi `url('admin/dashboard')` dan `url('/')`.

---

## 3. Helper global (`app/helpers.php`, autoload composer "files")

| Lama | Baru |
|---|---|
| `esc($v)` (layout.php) | `esc($v)` (di Blade cukup `{{ }}`) |
| `sentenceCase($t)` | `sentenceCase($t)` |
| `siteAsset($path)` | `siteAsset($path)` → `asset($path)?v=mtime` |
| `ddFormatMoney($amount, $cur)` | `ddFormatMoney()` → `CurrencyService::formatMoney()` |
| `ddFormatDisplay($usd)` | `ddFormatDisplay()` → `CurrencyService::formatDisplay()` |
| `ddDisplayCurrency()` | `ddDisplayCurrency()` |
| `productPriceView($p)` | `productPriceView()` → `Pricing::priceView()` |
| `renderProductCard($p)` | `renderProductCard()` → `ProductCard::render()` (`{!! !!}`) |
| – | `dd_row($x)`: array/stdClass/Model menjadi array |

`App\Support\Brand` punya alias Blade `Brand` (config/app.php `aliases`).

---

## 4. Pemetaan lengkap fungsi lama → Laravel

Notasi: `Class::method` berarti method instance; resolve dengan DI atau `app(Class::class)`. `static` berarti method statis.

### includes/brand.php
| Lama | Baru |
|---|---|
| `BRAND_NAME`, `BRAND_URL`, `BRAND_EST`, `BRAND_TAGLINE`, `BRAND_LOGO`, `BRAND_ICON`, `BRAND_MARK`, `BRAND_INSTAGRAM`, `BRAND_WHATSAPP`, `BRAND_EMAIL`, `BRAND_NEWSLETTER` | `App\Support\Brand::NAME`, `URL`, `EST`, `TAGLINE`, `LOGO`, `ICON`, `MARK`, `INSTAGRAM`, `WHATSAPP`, `EMAIL`, `NEWSLETTER` |
| `brandAboutCopy()` | `Brand::aboutCopy()` (static) |

### includes/currency_helper.php → `App\Services\CurrencyService` (singleton)
| Lama | Baru |
|---|---|
| `DD_BASE_CURRENCY`, `DD_BASE_DECIMALS` | `CurrencyService::BASE_CURRENCY`, `BASE_DECIMALS` |
| `ddRateFromIdr()` | `rateFromIdr()`. Cadangan: `config('passion.usd_rate_from_idr')` (belum ada di config, default 16000) |
| `ddConvertFromIdr($idr)` | `convertFromIdr()` |
| `ddConvertToIdr($usd)` | `convertToIdr()` |
| `ddFormatMoney()` | `formatMoney()` / helper `ddFormatMoney()` |
| `ddOrderCurrency($order)` | `orderCurrency()` |
| `ddProductBasePrice($product)` | `productBasePrice()` |
| `ddExchangeRates()` | `exchangeRates()`. Cache Laravel (file) 6 jam, key `dd-rates-usd-md5(key)`; data lama dipakai kalau API gagal |
| `ddDisplayCurrency()` | `displayCurrency()` (session `display_currency`) |
| `ddDisplayInfo()` | `displayInfo()` |
| `ddFormatDisplay()` | `formatDisplay()` |
| `ddDisplayJs()` | `displayJs()` (sudah dicetak oleh layout) |
| `ddClientIp()` | `clientIp()` |
| `ddCountryCurrencyMap()` | `countryCurrencyMap()` |
| `ddDetectVisitorCurrency()` | `detectVisitorCurrency()` (session `dd_geo`) |
| `ddEnsureCurrencyColumns()` | dihapus (migrasi) |
| `currencyGateModel()` (index.php) | `gateModel()` |
| set-currency.php (session `display_currency`, `currency_prompt_done`) | belum di-port (milik agen storefront); session key tetap sama |

### includes/pricing.php + layout.php → `App\Support\Pricing`
| Lama | Baru |
|---|---|
| `isDiscountActive($p)` | `Pricing::isDiscountActive()` |
| `productFinalPrice($p)` | `Pricing::finalPrice()` |
| `productComparePrice($p)` | `Pricing::comparePrice()` |
| `productPriceView($p)` | `Pricing::priceView()` / helper |
| `renderProductCard($p)` | `App\Support\ProductCard::render()` / helper. Link → `/product?slug=` |

### includes/layout.php
| Lama | Baru |
|---|---|
| `esc`, `sentenceCase`, `siteAsset` | helper global |
| `siteContext()` | dihapus. `$ctx` dibuat di layouts.app dan diteruskan ke partial menu/navbar |
| `siteCanonicalUrl($origin)` | `App\Support\SeoMeta::canonicalUrl()` |
| `siteStructuredData($origin, $extra)` | `SeoMeta::structuredData()` |
| `siteHeadOpen`, `siteBodyOpen`, `siteBodyClose`, `siteDocClose` | `layouts.app` (lihat §1) |

### includes/db_schema.php, includes/migrate.php
| Lama | Baru |
|---|---|
| `tableExists`, `tableColumns`, `columnExists` | dihapus (skema dijamin migrasi) |
| `ddRunMigrations`, `ddPendingMigrations`, `ddAppliedMigrations`, `ddApplyMigrations` | dihapus; diganti `php artisan migrate` |

### includes/catalog.php + home_data.php → `App\Actions\Catalog\*`
| Lama | Baru |
|---|---|
| `SEARCH_MAX_LENGTH` | `FetchProducts::SEARCH_MAX_LENGTH` |
| `fetchHeroSlides($pdo, $fallback)` | `FetchHeroSlides->handle($fallbackImage)` |
| `catalogSchema($pdo)` | dihapus. Skema sudah pasti: kategori lewat `categories`, stok dari `product_sizes`, ada `sort_order` dan `is_new` |
| `fetchCategories($pdo, $schema)` | `FetchCategories->handle()` |
| `fetchInStockProducts($pdo, $schema, $search, $category, $hideSoldOut)` | `FetchProducts->handle($search, $category, $hideSoldOut = true)` |
| `fetchRelatedProducts($pdo, $schema, $id, $slug, $limit)` | `FetchRelatedProducts->handle($productId, $categorySlug, $limit = 4)` |
| `buildCategoryTiles($products)` | `BuildCategoryTiles->handle($products)` (href `url('shop')`, `url('/?category=…')#products`) |

### includes/promo.php → `App\Support\PromoRules` (static) + `App\Actions\Promo\*`
| Lama | Baru |
|---|---|
| `PROMO_TYPES`, `PROMO_MIN_PAYABLE` | `PromoRules::TYPES`, `PromoRules::MIN_PAYABLE` |
| `promoEnsureSchema()` | dihapus |
| `promoNormalizeCode()` | `PromoRules::normalizeCode()` |
| `promoIsValidCodeFormat()` | `PromoRules::isValidCodeFormat()` |
| `promoFind($pdo, $code)` | `FindPromoCode->handle($code)` |
| `promoLabel($promo)` | `PromoRules::label()` |
| `promoCheck($promo, $subtotal, $now)` | `PromoRules::check()` |
| `promoDiscounts($promo, $subtotal, $ship)` | `PromoRules::discounts()` |
| `promoResolve($pdo, $code, $subtotal, $ship)` | `ResolvePromoCode->handle($code, $subtotal, $ship)` |
| `promoConsume($pdo, $id)` | `ConsumePromoCode->handle($promoId)` (panggil di dalam `DB::transaction`) |
| `promoOrderDiscount($order)` | `PromoRules::orderDiscount()` |

### includes/free_shipping.php → `App\Support\FreeShippingRules` + `App\Actions\FreeShipping\*`
| Lama | Baru |
|---|---|
| `FREE_SHIPPING_KEY`, `FREE_SHIPPING_SCOPES` | `FreeShippingRules::KEY`, `SCOPES` |
| `freeShippingSettings($pdo)` | `GetFreeShippingSettings->handle()` |
| `freeShippingSave($pdo, …)` | `SaveFreeShippingSettings->handle($enabled, $scope, $min)` |
| `freeShippingApplies($s, $mode, $subtotal)` | `FreeShippingRules::applies()` |
| `freeShippingSummary($s)` | `FreeShippingRules::summary()` |

### includes/site_lock.php, includes/site_gate.php
| Lama | Baru |
|---|---|
| `SITE_LOCK_KEY`, `SITE_LOCK_DEFAULT_PASSWORD`, `SITE_LOCK_MIN_LENGTH`, `SITE_LOCK_DEFAULT_MESSAGE` | `App\Support\SiteLockRules::KEY`, `DEFAULT_PASSWORD`, `MIN_LENGTH`, `DEFAULT_MESSAGE` |
| `siteLockNormalizePassword()` | `SiteLockRules::normalizePassword()` |
| `siteLockSettings($pdo)` | `App\Actions\SiteLock\GetSiteLockSettings->handle()` |
| `siteLockVerify()` | `SiteLockRules::verify()` |
| `siteLockStamp()` | `SiteLockRules::stamp()` |
| `siteLockSave($pdo, …)` | `SaveSiteLockSettings->handle($enabled, $message, $newPassword)` |
| `require includes/site_gate.php` | middleware `site.gate` (`App\Http\Middleware\SiteGate`). Session `site_unlocked` dan `site_entered`; `?enter=store`; 401 + `Cache-Control: no-store`. Fungsi JS di dalamnya (`pick`, `formed`, `ease`, `run`, `tick`) ada di view `site-gate` |

### includes/announcement.php → `App\Support\AnnouncementRules` / `AnnouncementRenderer` + `App\Actions\Announcement\*`
| Lama | Baru |
|---|---|
| `ANNOUNCEMENT_KEY`, `ANNOUNCEMENT_ANIMATIONS`, `ANNOUNCEMENT_DEFAULTS`, `ANNOUNCEMENT_ROTATING` | `AnnouncementRules::KEY`, `ANIMATIONS`, `DEFAULTS`, `ROTATING` |
| `announcementSettings($pdo)` | `GetAnnouncementSettings->handle()` |
| `announcementNormalize($in)` | `AnnouncementRules::normalize()` |
| `announcementSave($pdo, $s)` | `SaveAnnouncementSettings->handle($settings)` |
| `announcementForDisplay($pdo)` | `GetAnnouncementForDisplay->handle()` |
| `renderAnnouncement($a)` | `AnnouncementRenderer::render()` / `@include('partials.announcement')` |
| `announcementEsc()` | `esc()` |
| `announcementMessageHtml`, `announcementTrackHtml`, `announcementStageHtml`, `announcementRotatorScript` | `AnnouncementRenderer::messageHtml`, `trackHtml`, `stageHtml`, `rotatorScript`. `hold` adalah fungsi JS di dalam script |

### includes/analytics.php → `App\Actions\Analytics\*` + `App\Support\CountryDisplay`
| Lama | Baru |
|---|---|
| `ANALYTICS_BOT_PATTERN` | `TrackAnalyticsEvent::BOT_PATTERN` |
| `ensureAnalyticsTable()` | dihapus |
| `analyticsIsBot()` | `TrackAnalyticsEvent::isBot()` |
| `analyticsVisitorId()` | `TrackAnalyticsEvent::visitorId()` (session `sd_vid`) |
| `analyticsCountryCode()` | `TrackAnalyticsEvent::countryCode()` |
| `analyticsTrack($pdo, $event, $label, $pid)` | `TrackAnalyticsEvent->handle($event, $label, $productId)`. Konstanta `EVENT_PAGEVIEW`, `EVENT_PRODUCT_VIEW`, `EVENT_ADD_TO_CART`. pageview dan product_view sudah dicatat otomatis oleh layout; add-to-cart memanggil sendiri |
| `analyticsCountryName($code)` | `CountryDisplay::name()` (static) |
| `analyticsFlag($code)` | `CountryDisplay::flag()` (static) |
| `analyticsReport($pdo, $days)` | `BuildAnalyticsReport->handle($days)` |

### includes/sales_report.php → `App\Actions\Reports\BuildSalesReport`
| Lama | Baru |
|---|---|
| `salesReport($pdo, $days)` | `BuildSalesReport->handle($days)` |
| `salesToUsd($order)` | `BuildSalesReport::toUsd()` |
| `salesFetchPaid($pdo, $from, $to)` | `BuildSalesReport::fetchPaid($from, $to)` |
| `salesTotals($orders)` | `BuildSalesReport::totals()` |

### includes/home_media.php → `App\Actions\HomeMedia\FetchHomeMedia` + `App\Support\HomeMediaRenderer`
| Lama | Baru |
|---|---|
| `HOME_MEDIA_PLACEMENTS`, `HOME_JOURNAL_PLACEMENT`, `HOME_JOURNAL_ASPECT`, `HOME_JOURNAL_SHOW_TEXT`, `HOME_VIDEO_CAPTION` | `HomeMediaRenderer::PLACEMENTS`, `JOURNAL_PLACEMENT`, `JOURNAL_ASPECT`, `JOURNAL_SHOW_TEXT`, `VIDEO_CAPTION` |
| `isVideoItem($item)` | `HomeMediaRenderer::isVideoItem()` (static) |
| `ensureHomeMediaTable()` | dihapus |
| `fetchHomeMedia($pdo, $placement)` | `FetchHomeMedia->handle($placement)`. File dicek di `public_path()` |
| `mediaHtmlEscape()` | `esc()` |
| `renderVideoCaption($item)` | `HomeMediaRenderer::videoCaption()` |
| `firstVideoId(...$rows)` | `HomeMediaRenderer::firstVideoId()` (static) |
| `renderMediaItem(…)` | `HomeMediaRenderer::item()` |
| `renderHomeMedia($items, $alt, $priority, $captionId)` | `HomeMediaRenderer::render()` |

### includes/media_upload.php → `App\Actions\Media\StoreUploadedImage` + `App\Support\MediaFiles`
| Lama | Baru |
|---|---|
| `MEDIA_WEBP_QUALITY`, `MEDIA_GIF_MAX_BYTES`, `MEDIA_ALLOWED_MIME` | `StoreUploadedImage::WEBP_QUALITY`, `GIF_MAX_BYTES`, `ALLOWED_MIME` |
| `storeUploadedImage($_FILES['x'], $dirAbs, $dirWeb, $prefix, $maxWidth, $aspect)` | `StoreUploadedImage->handle(?UploadedFile $file, $dirAbs, $dirWeb, $prefix, $maxWidth = 2000, $aspect = null)`. `$dirAbs` = `public_path('assets/images/…/')` |
| `uploadedFileMime`, `loadGdImage`, `cropToAspect`, `resizeToWidth`, `saveResizedImage` | `StoreUploadedImage::mime`, `loadGdImage`, `cropToAspect`, `resizeToWidth`, `saveResized` |
| `deleteMediaFile($rel)` | `MediaFiles::delete()` (static, hanya di bawah `assets/images/`) |
| `storedImageSize($rel)` | `MediaFiles::imageSize()` (static) |

### includes/variants.php → `App\Support\Variants`
| Lama | Baru |
|---|---|
| `ddVariantColumnsReady`, `ddAddVariantColumns`, `ddUniqueIndexOn` | dihapus (migrasi) |
| `ddSizeLabelSql($pdo, $s, $ps)` | `Variants::sizeLabelSql($s = 's', $ps = 'ps')`, selalu versi dengan warna |
| `ddNormalizeHex($hex)` | `Variants::normalizeHex()` |

### includes/order_payment.php
| Lama | Baru |
|---|---|
| `ddMarkOrderPaid($pdo, $id, $provider, $ref, $note)` | `App\Actions\Orders\MarkOrderPaid->handle($orderId, $provider, $reference, $logNote)` → `['already_paid', 'warnings']` |
| `ddPaypalCharge($order)` | `App\Services\PayPalService::charge()` |
| `ddValidatePaypalCapture(…)` | `PayPalService::validateCapture(…)` |

### includes/kasera_return.php → `App\Actions\Orders\HandleKaseraReturn`
| Lama | Baru |
|---|---|
| `KASERA_PAID_STATUSES` | `HandleKaseraReturn::PAID_STATUSES` |
| `handleKaseraReturn($pdo)` | `HandleKaseraReturn->handle($request->query())` mengembalikan `?RedirectResponse`. Controller beranda: `if ($r = …) return $r;` |
| `redirectToPaymentPopup($no, $sent)` | `HandleKaseraReturn::redirectToPaymentPopup()` → `/?payment_uploaded=1&invoice_email=…&order=…` |
| `findOrderByNumber($pdo, $no)` | `HandleKaseraReturn::findOrderByNumber()` |
| `markOrderPaid($pdo, $order)` | `HandleKaseraReturn::markOrderPaid()` |

### includes/email_helpers.php → `App\Services\MailService`
| Lama | Baru |
|---|---|
| `DD_SMTP_*` | `config('passion.smtp.*')`; `MailService::smtpConfig()` |
| `DD_SMTP_FROM_NAME`, `DD_ADMIN_EMAIL`, `DD_SITE_URL` | `Brand::NAME`, `MailService::ADMIN_EMAIL`, `MailService::SITE_URL` |
| `getDDOrderItemsForEmail($pdo, $id)` | `orderItemsForEmail($orderId)` |
| `formatDDEmailMoney($amount, $cur)` | `formatMoney()` |
| `sendDDInvoiceEmail($pdo, $order)` | `sendInvoiceEmail($order)` → bool |
| (PHPMailer manual, mis. admin/send-resi) | `createMailer($keepAlive = false, $password = null)`. Untuk resi admin: `createMailer(password: config('passion.admin_smtp_password') ?: null)` |

### includes/campaign_mail.php → `App\Services\CampaignMailService`
| Lama | Baru |
|---|---|
| `CAMPAIGN_BATCH_SIZE` | `CampaignMailService::BATCH_SIZE` |
| `campaignEnsureSchema()` | dihapus |
| `campaignRecipients($pdo)` | `recipients()` |
| `campaignUnsubscribeToken($email)` | `unsubscribeToken()` (rahasia sama, jadi link lama tetap valid) |
| `campaignUnsubscribeUrl($email)` | `unsubscribeUrl()` → `https://passion-garage.id/unsubscribe?email=…&token=…` |
| `campaignRenderBody()` | `renderBody()` |
| `campaignCreateMailer()` | `MailService::createMailer(keepAlive: true)` |
| `campaignSendBatch($rcpt, $subj, $msg)` | `sendBatch()` |

### includes/custom_payment.php
| Lama | Baru |
|---|---|
| `CP_MAX_USD`, `CP_PAYER_FIELDS` | `App\Actions\CustomPayments\CreateCustomPayment::MAX_USD`, `PAYER_FIELDS` |
| `cpEnsureSchema()` | dihapus |
| `cpCurrencies()` | `App\Support\PaymentCurrencies::all()` |
| `cpConvertToUsd($amount, $cur)` | `PaymentCurrencies::convertToUsd()` |
| `cpCleanPayer($input)` | `CreateCustomPayment::cleanPayer()` |
| `cpCreate($pdo, $title, $amount, $cur, $payer)` | `CreateCustomPayment->handle($title, $amount, $currency, $payerInput)` → `[row, error]` |
| `cpFind($pdo, $ref)` | `App\Actions\CustomPayments\FindCustomPayment->handle($reference)` |

### config/env.php, config/database.php, config/admin_auth.php, bootstrap-paypal.php
| Lama | Baru |
|---|---|
| `ddSecret($key)` | `config('passion.*')` (dari .env) |
| `db()` / `$pdo` | `DB` facade / Eloquent |
| `getSettings()` | `App\Services\SettingsService::getSettings()` |
| `PAYPAL_MODE`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | `config('passion.paypal.mode|client_id|client_secret')`; `PayPalService::mode()`, `clientId()` |
| `$paypalClient` (bootstrap-paypal.php) | `PayPalService::client()` |
| config/admin_auth.php | `config('passion.admin')` |
| (baca/tulis `admin_settings`) | `SettingsService::adminValue($key)`, `adminJson($key)`, `saveAdminValue($key, $value)` |

### config/kasera.php + config/kasera_client.php → `App\Services\KaseraClient` (singleton)
| Lama | Baru |
|---|---|
| `KASERA_ENABLED`, `KASERA_API_KEY`, `KASERA_WEBHOOK_SECRET`, `KASERA_API_BASE_URL`, `SITE_BASE_URL` | `config('passion.kasera.*')`, `config('passion.site_url')`; `KaseraClient::isEnabled()`, `webhookSecret()` |
| `class KaseraApiException` | `App\Exceptions\KaseraApiException` |
| `kaseraApiRequest($m, $path, $body, $idem)` | `request()` |
| `kaseraCreateTransaction()`, `kaseraGetTransaction()` | `createTransaction()`, `getTransaction()` |
| `kaseraVerifyWebhookSignatureV1()`, `kaseraVerifyWebhookSignatureLegacy()` | `verifyWebhookSignatureV1()`, `verifyWebhookSignatureLegacy()` |
| `kaseraNormalizePhoneE164()` | `normalizePhoneE164()` |
| `kaseraPaymentMethods()`, `kaseraEnabledMethods()` | `paymentMethods()`, `enabledMethods()` (Cache 10 menit) |
| `kaseraAmountLimits()`, `kaseraIsPaidStatus()`, `kaseraAsciiName()` | `amountLimits()`, `isPaidStatus()`, `asciiName()` |
| `kaseraEnsureColumns()` | dihapus |
| `kaseraAmountIdr()`, `kaseraBuildPayload()` | `amountIdr()`, `buildPayload()` |
| `kaseraEnsureTransactionForOrder($pdo, $order, $method)` | `ensureTransactionForOrder($order, $method)` |
| `kaseraSyncOrderStatus($pdo, $order)` | `syncOrderStatus($order)` (throttle 10 detik lewat `Cache::add`) |
| `kaseraSendInvoiceSafe($pdo, $id)` | `sendInvoiceSafe($orderId)` |

### config/rajaongkir.php, intl_shipping.php, intl_countries.php, calculate-*.php, get-*.php → `App\Services\ShippingService`
Controller endpoint (milik agen checkout) cukup `return ShippingService::json($shipping->xxxResponse(...));`. Bentuk JSON dan status HTTP sama dengan versi lama.

| Lama | Baru |
|---|---|
| config/rajaongkir.php | `config('passion.rajaongkir')`; `ShippingService::config()` |
| `INTL_FLAT_SHIPPING_USD`, `INTL_SHIPPING_SERVICE` | `ShippingService::INTL_FLAT_SHIPPING_USD`, `INTL_SHIPPING_SERVICE` |
| config/intl_countries.php | `config('intl_countries')` (disalin ke config/intl_countries.php) |
| `intlCouriers()`, `intlCountries()`, `intlSearchCountries()`, `intlFindCountry()`, `intlShippingServices()` | method bernama sama di `ShippingService` |
| config/get-intl-countries.php | `intlCountriesResponse($search, $limit)` |
| config/calculate-intl-shipping.php | `calculateIntlShippingResponse($destination, $courier)` |
| config/get-domestic-destinations.php | `domesticDestinationsResponse($search, $limit, $offset)` |
| config/get-international-destinations.php | `internationalDestinationsResponse($search, $limit, $offset)` |
| config/calculate-domestic-shipping.php + `normalizeDomesticServices()` | `calculateDomesticShippingResponse($dest, $courier, $weight, $price)`; `normalizeServices($raw, false)` |
| config/calculate-shipping.php + `normalizeRajaOngkirServices()` | `calculateShippingResponse(…)`; `normalizeServices($raw, true)` |
| config/ongkir.php | tidak di-port. Isinya script debug yang menyimpan API key secara hard-code |

### config/b_xendit.php, config/b_xendit-helper.php
Dihapus karena Xendit tidak dipakai. `xenditCreatePaymentSession()` tidak di-port.

### admin/_auth.php + admin/_guard.php → `App\Services\AdminAuth` (singleton) + middleware `admin.auth`
| Lama | Baru |
|---|---|
| `ddAdminConfig()` | `config()` (= `config('passion.admin')`) |
| `ddAdminIsHttps()` | `isHttps()` |
| `ddAdminStartSession()` | dihapus. Kunci admin disimpan di sesi Laravel biasa |
| `ddAdminDb()` | dihapus |
| `ddAdminCurrentHash($refresh)` | `currentHash()` |
| `ddAdminPwVersion()` | `pwVersion()` |
| (cek password di login.php) | `verifyPassword($plain)` (menolak hash kosong dan `__HASH__`) |
| `ddAdminSetPassword($new)` | `setPassword()` → `?string` error |
| `ddAdminCsrf()` | `csrf()` (session `admin_csrf`; form baru cukup `@csrf`) |
| `ddAdminIsLoggedIn()` | `isLoggedIn()` |
| `ddAdminLoginOk()` | `loginOk()` (regenerate session, `admin` = `['id' => 1, 'via' => 'password']`) |
| `ddAdminLogout()` | `logout()`. Hanya menghapus kunci `admin_*` dan `admin`; sesi toko tetap |
| `ddAdminAttemptFile`, `ddAdminAttemptState`, `ddAdminLockedSeconds`, `ddAdminRegisterFailure`, `ddAdminClearFailures` | dihapus — kunci "Too many attempts" dimatikan; password pertama dibuat dari /admin/login (`needsSetup`, `CreateAdminPassword`) |
| `ddAdminSafeNext($next)` | `safeNext()`. Menerima `dashboard-orders?x=1` maupun `dashboard-orders.php?x=1`; default `dashboard`; redirect dengan `url('admin/' . $next)` |
| admin/_guard.php | middleware `admin.auth`. Belum login → 302 `/admin/login?next=<halaman>?<query>`; AJAX → 401 `{"success":false,"message":"Not authenticated."}`; selalu `Cache-Control: no-store` |
| `$navGroups` (dashboard.php) | `App\Support\AdminNavigation::groups($pending)`, `pendingOrdersCount()` |

---

## 5. Kunci sesi dan cookie (sama dengan versi lama)

`display_currency`, `currency_prompt_done`, `dd_geo`, `sd_vid`, `site_unlocked`, `site_entered`, `admin_ok`, `admin_last`, `admin_pw_ver`, `admin`, `admin_csrf`.
Kunci keranjang atau user yang dipakai halaman (`guest_cart`, `user`, …) dibiarkan sama oleh agen halaman.
Nama cookie sesi sekarang memakai nama sesi Laravel (bukan `PHPSESSID`/`DDADMINSESS`).
