<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CheckoutCart;
use App\Actions\Checkout\PreviewPromoCode;
use App\Http\Controllers\Checkout\Concerns\RendersCheckoutPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\ApplyPromoRequest;
use Illuminate\Http\JsonResponse;

/** POST /checkout dengan ajax_apply_promo=1: pratinjau kode promo terhadap subtotal keranjang saat ini. */
final class ApplyPromoController extends Controller
{
    use RendersCheckoutPage;

    public function __invoke(ApplyPromoRequest $request, PreviewPromoCode $previewPromoCode): JsonResponse
    {
        $payload = $request->payload();
        $subtotal = CheckoutCart::subtotal($this->loadCartItems($request, $payload->mode));

        return response()->json($previewPromoCode->handle($payload, $subtotal));
    }
}
