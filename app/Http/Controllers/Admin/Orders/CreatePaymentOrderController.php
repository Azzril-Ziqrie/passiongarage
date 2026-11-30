<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\CreateCustomPaymentPayPalOrder;
use App\Http\Requests\Admin\Orders\CreateCustomPaymentOrderRequest;
use Illuminate\Http\JsonResponse;

/** POST /admin/payment-create-order?ref=REFERENCE (dulu admin/payment-create-order.php). JSON {id} / {error}. */
final readonly class CreatePaymentOrderController
{
    public function __construct(
        private CreateCustomPaymentPayPalOrder $createPayPalOrder,
    ) {}

    public function __invoke(CreateCustomPaymentOrderRequest $request): JsonResponse
    {
        [$status, $body] = $this->createPayPalOrder->handle($request->payload());

        return response()->json($body, $status);
    }
}