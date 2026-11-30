<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** Pilihan metode Kasera: kode metode langsung (qris, va_bca, …) atau "checkout" (pilih di halaman Kasera). */
final readonly class StartKaseraPaymentPayload
{
    /** Nilai kasera_method untuk "E-wallet & other methods": pembeli memilih sendiri di halaman Kasera. */
    public const HOSTED_CHECKOUT = 'checkout';

    public function __construct(
        public string $method,
    ) {}

    public function isDirect(): bool
    {
        return $this->method !== self::HOSTED_CHECKOUT;
    }

    /** @return array{kasera_method: string} */
    public function toArray(): array
    {
        return ['kasera_method' => $this->method];
    }
}
