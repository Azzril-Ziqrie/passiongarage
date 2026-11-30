<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** Detail pembayar opsional di halaman pembayaran (save_payer). Nilai mentah; dipotong/di-null-kan di Action. */
final readonly class SavePayerPayload
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone,
    ) {}

    /** @return array{payer_name: string, payer_email: string, payer_phone: string} */
    public function toArray(): array
    {
        return ['payer_name' => $this->name, 'payer_email' => $this->email, 'payer_phone' => $this->phone];
    }
}
