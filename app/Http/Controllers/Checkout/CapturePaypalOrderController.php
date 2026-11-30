<?php

declare(strict_types=1);

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CapturePaypalOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CapturePaypalOrderRequest;
use Illuminate\Http\JsonResponse;

/** POST /paypal-capture-order.php (body JSON {order_number, paypal_order_id}) → {status: COMPLETED|ERROR, …}. */
final class CapturePaypalOrderController extends Controller
{
    public function __invoke(CapturePaypalOrderRequest $request, CapturePaypalOrder $capturePaypalOrder): JsonResponse
    {
        return $capturePaypalOrder->handle($request->payload())->toResponse();
    }
}
