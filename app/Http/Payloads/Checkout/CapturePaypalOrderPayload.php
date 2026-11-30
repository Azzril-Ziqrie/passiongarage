<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** Body JSON paypal-capture-order.php: {order_number, paypal_order_id}. */
final readonly class CapturePaypalOrderPayload
{
    public function __construct(
        public string $orderNumber,
        public string $paypalOrderId,
    ) {}

    /** @return array{order_number: string, paypal_order_id: string} */
    public function toArray(): array
    {
        return ['order_number' => $this->orderNumber, 'paypal_order_id' => $this->paypalOrderId];
    }
}
