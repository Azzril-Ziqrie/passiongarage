<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** paypal-create-order.php: nomor order dari ?order= (atau POST order). */
final readonly class CreatePaypalOrderPayload
{
    public function __construct(
        public string $orderNumber,
    ) {}

    /** @return array{order: string} */
    public function toArray(): array
    {
        return ['order' => $this->orderNumber];
    }
}
