<?php

declare(strict_types=1);

/*
| Checkout, pembayaran (PayPal / Kasera), webhook Kasera, invoice, dan endpoint AJAX ongkir.
| URL sama persis dengan versi PHP native. GET ke URL .php (mis. /checkout.php) dialihkan 301 ke versi
| tanpa ekstensi oleh middleware LegacyPhpRedirect; POST ke URL .php didaftarkan langsung di sini karena
| JS lama memanggilnya dengan .php. Semua POST yang dipanggil JS / pihak luar dikecualikan dari CSRF
| di bootstrap/app.php (checkout, paypal-*, kasera-webhook, config/*).
*/

use App\Http\Controllers\Checkout;
use Illuminate\Support\Facades\Route;

/* ── Halaman checkout & pembayaran (di balik site gate, seperti checkout.php lama) ── */
Route::middleware('site.gate')->group(function (): void {
    Route::get('/checkout', Checkout\ShowCheckoutController::class)->name('checkout');
    // POST: form checkout, AJAX qty/hapus/promo, detail pembayar, metode Kasera, bukti transfer.
    Route::legacyPost('/checkout', Checkout\SubmitCheckoutController::class)->name('checkout.submit');
});

/* ── PayPal (dipanggil SDK PayPal di halaman pembayaran) ── */
Route::match(['GET', 'POST'], '/paypal-create-order', Checkout\CreatePaypalOrderController::class)->name('paypal.create');
Route::post('/paypal-create-order.php', Checkout\CreatePaypalOrderController::class);
Route::match(['GET', 'POST'], '/paypal-capture-order', Checkout\CapturePaypalOrderController::class)->name('paypal.capture');
Route::post('/paypal-capture-order.php', Checkout\CapturePaypalOrderController::class);

/* ── Webhook Kasera Pay: URL /kasera-webhook.php terdaftar di dashboard Kasera — jangan diubah ── */
Route::match(['GET', 'POST'], '/kasera-webhook', Checkout\KaseraWebhookController::class)->name('kasera.webhook');
Route::post('/kasera-webhook.php', Checkout\KaseraWebhookController::class);

/* ── generate-invoice (dulu pustaka tanpa output; PDF dibuat lewat App\Actions\Checkout\GenerateInvoicePdf) ── */
Route::get('/generate-invoice', Checkout\GenerateInvoiceController::class)->name('invoice.generate');

/* ── AJAX ongkir: dipanggil JS dengan .php, TIDAK dialihkan (lihat LegacyPhpRedirect::EXCLUDED) ── */
Route::prefix('config')->middleware('throttle:60,1')->group(function (): void {
    Route::match(['GET', 'POST'], '/get-domestic-destinations.php', Checkout\DomesticDestinationsController::class);
    Route::match(['GET', 'POST'], '/get-international-destinations.php', Checkout\InternationalDestinationsController::class);
    Route::match(['GET', 'POST'], '/get-intl-countries.php', Checkout\IntlCountriesController::class);
    Route::match(['GET', 'POST'], '/calculate-domestic-shipping.php', Checkout\CalculateDomesticShippingController::class);
    Route::match(['GET', 'POST'], '/calculate-intl-shipping.php', Checkout\CalculateIntlShippingController::class);
    Route::match(['GET', 'POST'], '/calculate-shipping.php', Checkout\CalculateShippingController::class);
});
