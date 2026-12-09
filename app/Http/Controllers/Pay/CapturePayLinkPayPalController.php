<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Actions\Admin\Orders\CaptureCustomPaymentPayPalOrder;
use App\Actions\CustomPayments\FindCustomPayment;
use App\Http\Payloads\Admin\Orders\CaptureCustomPaymentPayload;
use App\Support\ShippingCarriers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /pay/{reference}/paypal-capture: tangkap pembayaran PayPal link DHL (nominal & reference dicek ulang di server). */
final readonly class CapturePayLinkPayPalController
{
    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private CaptureCustomPaymentPayPalOrder $capture,
    ) {}

    public function __invoke(Request $request, string $reference): JsonResponse
    {
        $payment = $this->findCustomPayment->handle($reference);
        if ($payment === null || ShippingCarriers::isLocal($payment['shipping_method'])) {
            return response()->json(['error' => 'Payment not found.'], 404);
        }
        [$status, $body] = $this->capture->handle(new CaptureCustomPaymentPayload($reference, trim((string) $request->input('paypal_order_id', ''))));

        return response()->json($body, $status);
    }
}
