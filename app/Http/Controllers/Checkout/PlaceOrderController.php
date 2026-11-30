<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CurrentCustomerId;
use App\Actions\Checkout\PlaceOrder;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\PlaceOrderRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * POST /checkout (form checkout): buat order lalu ke halaman pembayaran /checkout?order=…;
 * gagal → form ditampilkan ulang dengan pesan error.
 */
final class PlaceOrderController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(PlaceOrderRequest $request, PlaceOrder $placeOrder, CurrentCustomerId $customer): RedirectResponse|View
    {
        $payload = $request->payload();
        $cartItems = $this->loadCartItems($request, $payload->mode);

        $result = $placeOrder->handle($payload, $cartItems, $customer->handle());
        if ($result->orderNumber !== null) {
            // Order sudah tersimpan (payment_status = pending). Pembayaran ditampilkan langsung di halaman checkout.
            return redirect(url('checkout') . '?order=' . urlencode($result->orderNumber));
        }

        return $this->renderCheckoutPage($request, null, $result->form, $result->error);
    }
}
