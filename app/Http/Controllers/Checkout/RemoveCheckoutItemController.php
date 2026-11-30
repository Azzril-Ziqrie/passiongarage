<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CurrentCustomerId;
use App\Actions\Checkout\RemoveCheckoutItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CheckoutItemRequest;
use Illuminate\Http\JsonResponse;

/** POST /checkout dengan ajax_remove_item=1: hapus barang → {success: true}. */
final class RemoveCheckoutItemController extends Controller
{
    public function __invoke(CheckoutItemRequest $request, RemoveCheckoutItem $removeItem, CurrentCustomerId $customer): JsonResponse
    {
        $removeItem->handle($request->payload(), $customer->handle());
        return response()->json(['success' => true]);
    }
}
