<?php

declare(strict_types=1);

namespace App\Actions\Checkout\Results;

/**
 * Hasil submit form checkout: nomor order baru (→ redirect ke halaman pembayaran), atau pesan error
 * dan isi form (untuk ditampilkan ulang).
 */
final readonly class PlaceOrderResult
{
    /** @param array<string, string> $form */
    private function __construct(
        public ?string $orderNumber,
        public string $error,
        public array $form,
    ) {}

    /** @param array<string, string> $form */
    public static function created(string $orderNumber, array $form): self
    {
        return new self($orderNumber, '', $form);
    }

    /** @param array<string, string> $form */
    public static function failed(string $error, array $form): self
    {
        return new self(null, $error, $form);
    }
}
