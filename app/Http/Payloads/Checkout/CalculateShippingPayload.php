<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** POST hitung ongkir: destination, courier, weight (gram, mentah), price ('lowest'|'highest', mentah). */
final readonly class CalculateShippingPayload
{
    public function __construct(
        public string $destination,
        public string $courier,
        public int $weight,
        public string $price,
    ) {}

    /** @return array{destination: string, courier: string, weight: int, price: string} */
    public function toArray(): array
    {
        return [
            'destination' => $this->destination,
            'courier' => $this->courier,
            'weight' => $this->weight,
            'price' => $this->price,
        ];
    }
}
