<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CreatePaypalOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CreatePaypalOrderRequest;
use Illuminate\Http\JsonResponse;

/** POST /paypal-create-order.php?order=… (tombol PayPal di halaman pembayaran) → {id, orderID, status} / {error}. */
final class CreatePaypalOrderController extends Controller
{
    public function __invoke(CreatePaypalOrderRequest $request, CreatePaypalOrder $createPaypalOrder): JsonResponse
    {
        return $createPaypalOrder->handle($request->payload())->toResponse();
    }
}
