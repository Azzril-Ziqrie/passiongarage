<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CurrentCustomerId;
use App\Actions\Checkout\UpdateCheckoutQuantity;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CheckoutItemRequest;
use Illuminate\Http\JsonResponse;

/** POST /checkout dengan ajax_update_qty=1: ubah jumlah barang → JSON subtotal/berat baru. */
final class UpdateCheckoutQuantityController extends Controller
{
    public function __invoke(CheckoutItemRequest $request, UpdateCheckoutQuantity $updateQuantity, CurrentCustomerId $customer): JsonResponse
    {
        return response()->json($updateQuantity->handle($request->payload(), $customer->handle()));
    }
}
