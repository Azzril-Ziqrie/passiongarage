<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\Orders\ApprovePaymentController;
use App\Http\Controllers\Admin\Orders\CapturePaymentController;
use App\Http\Controllers\Admin\Orders\CreatePaymentOrderController;
use App\Http\Controllers\Admin\Orders\RejectPaymentController;
use App\Http\Controllers\Admin\Orders\SendPaymentLinkController;
use App\Http\Controllers\Admin\Orders\ShowOrderDetailController;
use App\Http\Controllers\Admin\Orders\ShowOrdersDashboardController;
use App\Http\Controllers\Admin\Orders\ShowPaymentsController;
use App\Http\Controllers\Admin\Orders\ShowSendResiController;
use App\Http\Controllers\Admin\Orders\StoreCustomPaymentController;
use App\Http\Controllers\Admin\Orders\SubmitSendResiController;
use Illuminate\Support\Facades\Route;

/*
| Admin: order, verifikasi pembayaran, pembayaran manual PayPal, kirim resi.
| GET /admin/x.php → 301 /admin/x ditangani middleware global LegacyPhpRedirect;
| POST lama didaftarkan dengan dan tanpa .php lewat Route::legacyPost.
| payment-create-order & payment-capture dikecualikan dari CSRF Laravel ('admin/payment-*' di bootstrap/app.php);
| keduanya memeriksa header X-CSRF-Token terhadap token admin sendiri (AdminJsonRequest).
*/

Route::middleware('admin.auth')->prefix('admin')->group(function (): void {
    Route::get('dashboard-orders', ShowOrdersDashboardController::class);
    Route::get('order-detail', ShowOrderDetailController::class);

    Route::legacyPost('approve-payment', ApprovePaymentController::class);
    Route::legacyPost('reject-payment', RejectPaymentController::class);

    Route::get('payments', ShowPaymentsController::class);
    Route::legacyPost('payments', StoreCustomPaymentController::class);
    Route::post('payments/send-link', SendPaymentLinkController::class);
    Route::legacyPost('payment-create-order', CreatePaymentOrderController::class);
    Route::legacyPost('payment-capture', CapturePaymentController::class);

    Route::get('send-resi', ShowSendResiController::class);
    Route::legacyPost('send-resi', SubmitSendResiController::class);
});
