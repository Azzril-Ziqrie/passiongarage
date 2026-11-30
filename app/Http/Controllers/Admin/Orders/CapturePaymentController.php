<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Orders;

use App\Actions\Admin\Orders\CaptureCustomPaymentPayPalOrder;
use App\Http\Requests\Admin\Orders\CaptureCustomPaymentRequest;
use Illuminate\Http\JsonResponse;

/** POST /admin/payment-capture (dulu admin/payment-capture.php). JSON {status, message|error}. */
final readonly class CapturePaymentController
{
    public function __construct(
        private CaptureCustomPaymentPayPalOrder $capturePayPalOrder,
    ) {}

    public function __invoke(CaptureCustomPaymentRequest $request): JsonResponse
    {
        [$status, $body] = $this->capturePayPalOrder->handle($request->payload());

        return response()->json($body, $status);
    }
}