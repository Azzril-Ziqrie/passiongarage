<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront;
use Illuminate\Support\Facades\Route;

/*
| Storefront: beranda, halaman info, file SEO, newsletter, mata uang, dan fallback 404.
| /index, /index.php dan GET /x.php → 301 ditangani middleware global LegacyPhpRedirect.
*/

// Halaman di balik site gate (GET|HEAD|POST: form password gate POST ke URL halaman itu sendiri).
Route::storefront('/', Storefront\HomeController::class)->name('home');
Route::storefront('/about', Storefront\AboutController::class)->name('about');
Route::storefront('/contact', Storefront\ContactController::class)->name('contact');
Route::storefront('/faq', Storefront\FaqController::class)->name('faq');
Route::storefront('/privacy', Storefront\PrivacyController::class)->name('privacy');
Route::storefront('/terms', Storefront\TermsController::class)->name('terms');
Route::storefront('/shipping', Storefront\ShippingController::class)->name('shipping');
Route::storefront('/blogs', Storefront\BlogsController::class)->name('blogs');
// Alamat lama artikel → /blogs (301, ?id ikut): /research, /blog, /research.php?id=5, dst.
Route::get('/{old}', Storefront\BlogsRedirectController::class)->where('old', '(?i)(research|blog)(\.php)?');
Route::storefront('/lookbook', Storefront\LookbookController::class)->name('lookbook');

// Halaman link untuk bio media sosial (di luar site gate).
Route::get('/links', Storefront\LinksController::class)->name('links');

// SEO/GEO: file dinamis yang disajikan dengan nama statis (dulu robots.php, sitemap.php, llms.php).
Route::get('/robots.txt', Storefront\RobotsController::class)->name('robots');
Route::get('/sitemap.xml', Storefront\SitemapController::class)->name('sitemap');
Route::get('/llms.txt', Storefront\LlmsController::class)->name('llms');

// Kotak newsletter di footer (fetch POST; dulu newsletter.php). Metode lain → 405 JSON.
Route::middleware('throttle:5,1')->group(function (): void {
    Route::legacyPost('/newsletter', Storefront\NewsletterController::class)->name('newsletter');
});
Route::get('/newsletter', Storefront\NewsletterMethodNotAllowedController::class);

Route::get('/unsubscribe', Storefront\UnsubscribeController::class)->name('unsubscribe');
Route::get('/set-currency', Storefront\SetCurrencyController::class)->name('set-currency');

// Link lama halaman pembayaran → /checkout (301).
Route::get('/payment', Storefront\PaymentController::class)->name('payment');

// Alamat tanpa ekstensi yang tidak ada (/asdasd) → beranda ?notfound=1 (dulu 404.php).
Route::fallback(Storefront\NotFoundController::class);
