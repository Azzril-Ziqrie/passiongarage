<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Actions\Admin\Orders\CreateCustomPaymentPayPalOrder;
use App\Actions\CustomPayments\FindCustomPayment;
use App\Http\Payloads\Admin\Orders\CreateCustomPaymentOrderPayload;
use App\Support\ShippingCarriers;
use Illuminate\Http\JsonResponse;

/** POST /pay/{reference}/paypal-create: order PayPal (USD) untuk link DHL. Nominal dari database. */
final readonly class CreatePayLinkPayPalOrderController
{
    public function __construct(
        private FindCustomPayment $findCustomPayment,
        private CreateCustomPaymentPayPalOrder $createOrder,
    ) {}

    public function __invoke(string $reference): JsonResponse
    {
        $payment = $this->findCustomPayment->handle($reference);
        if ($payment === null || ShippingCarriers::isLocal($payment['shipping_method'])) {
            return response()->json(['error' => 'Payment not found.'], 404);
        }
        [$status, $body] = $this->createOrder->handle(new CreateCustomPaymentOrderPayload($reference));

        return response()->json($body, $status);
    }
}
