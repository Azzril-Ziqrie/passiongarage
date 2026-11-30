<?php

declare(strict_types=1);

namespace App\Actions\Checkout\Results;

/** Hasil langkah pembayaran (pilih metode Kasera / upload bukti): redirect ke URL, atau pesan error di halaman. */
final readonly class PaymentStepResult
{
    private function __construct(
        public ?string $redirectTo,
        public string $error,
    ) {}

    public static function redirect(string $url): self
    {
        return new self($url, '');
    }

    public static function error(string $message): self
    {
        return new self(null, $message);
    }
}
