<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\FindOrderByNumber;
use App\Actions\Checkout\StartKaseraPayment;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\StartKaseraPaymentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * POST /checkout?order=… dengan kasera_method: buat tagihan Kasera (QRIS / VA / halaman Kasera).
 * Sukses → redirect; gagal → halaman pembayaran dengan pesan error.
 */
final class StartKaseraPaymentController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(StartKaseraPaymentRequest $request, FindOrderByNumber $findOrder, StartKaseraPayment $startKaseraPayment): RedirectResponse|View
    {
        $order = $findOrder->handle($this->payOrderNumber($request));
        if ($order === null) {
            return redirect(url('checkout'));
        }

        $result = $startKaseraPayment->handle($order, $request->payload());
        if ($result->redirectTo !== null) {
            return redirect($result->redirectTo);
        }
        return $this->renderCheckoutPage($request, $order, payError: $result->error);
    }
}
