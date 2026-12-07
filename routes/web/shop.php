<?php

declare(strict_types=1);

/*
| Area Shop: katalog, detail produk, keranjang, buy now, akun pelanggan.
| URL sama dengan versi PHP native (tanpa .php). GET ke URL .php dialihkan 301 oleh middleware global
| LegacyPhpRedirect; POST ke URL .php lama tetap diterima (didaftarkan juga dengan .php).
|
| Halaman (shop, product, cart, register) memakai site gate; endpoint AJAX & logout tidak (sama seperti dulu).
*/

use App\Http\Controllers\Shop;
use Illuminate\Support\Facades\Route;

/* ── halaman storefront (GET|HEAD|POST + site.gate) ─────────────── */
Route::storefront('/shop', Shop\IndexController::class)->name('shop.index');
Route::storefront('/product', Shop\ProductController::class)->name('shop.product');

Route::middleware('site.gate')->group(function (): void {
    Route::get('/cart', Shop\CartController::class)->name('shop.cart');
    Route::post('/cart', Shop\RemoveCartItemController::class)->name('shop.cart.remove');
    Route::post('/cart.php', Shop\RemoveCartItemController::class);

    Route::get('/register', Shop\ShowRegisterController::class)->name('shop.register');
    Route::post('/register', Shop\RegisterController::class)->middleware('throttle:10,1')->name('shop.register.store');
    Route::post('/register.php', Shop\RegisterController::class)->middleware('throttle:10,1');

    // Form password site gate bisa POST ke URL .php lama (mis. /shop.php) — tetap diterima.
    Route::post('/shop.php', Shop\IndexController::class);
    Route::post('/product.php', Shop\ProductController::class);
});

/* ── endpoint JSON (dipanggil fetch() dari public/assets/js) ────── */
// GET/HEAD dijawab controller dengan JSON 405 / {success:false} / redirect seperti versi lama.
Route::match(['GET', 'HEAD', 'POST'], '/add-to-cart', Shop\AddToCartController::class)->name('shop.add-to-cart');
Route::post('/add-to-cart.php', Shop\AddToCartController::class);

Route::match(['GET', 'HEAD', 'POST'], '/buy-now', Shop\BuyNowController::class)->name('shop.buy-now');
Route::post('/buy-now.php', Shop\BuyNowController::class);

Route::match(['GET', 'HEAD', 'POST'], '/sync-cart', Shop\SyncCartController::class)->name('shop.sync-cart');
Route::post('/sync-cart.php', Shop\SyncCartController::class);

Route::match(['GET', 'HEAD', 'POST'], '/auth_api', Shop\AuthApiController::class)->middleware('throttle:10,1')->name('shop.auth-api');
Route::post('/auth_api.php', Shop\AuthApiController::class)->middleware('throttle:10,1');

/* ── logout (semua method, tanpa site gate) ─────────────────────── */
Route::match(['GET', 'HEAD', 'POST'], '/logout', Shop\LogoutController::class)->name('shop.logout');
Route::post('/logout.php', Shop\LogoutController::class);
