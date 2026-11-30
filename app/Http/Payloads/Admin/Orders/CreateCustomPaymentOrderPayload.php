<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class CreateCustomPaymentOrderPayload
{
    public function __construct(
        public string $reference,
    ) {}

    /** @return array{reference: string} */
    public function toArray(): array
    {
        return ['reference' => $this->reference];
    }
}
