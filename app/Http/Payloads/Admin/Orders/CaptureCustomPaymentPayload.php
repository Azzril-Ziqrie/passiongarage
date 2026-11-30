<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class CaptureCustomPaymentPayload
{
    public function __construct(
        public string $reference,
        public string $paypalOrderId,
    ) {}

    /** @return array{reference: string, paypal_order_id: string} */
    public function toArray(): array
    {
        return [
            'reference' => $this->reference,
            'paypal_order_id' => $this->paypalOrderId,
        ];
    }
}
