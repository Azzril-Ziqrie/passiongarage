<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Http\Payloads\Checkout\SavePayerPayload;
use App\Models\Order;

/**
 * Simpan detail pembayar (opsional) sebuah order. String kosong disimpan sebagai NULL.
 * (dulu savePayerDetails() + nullIfBlank() di checkout.php)
 */
final readonly class SavePayerDetails
{
    private const NAME_MAX = 150;
    private const EMAIL_MAX = 150;
    private const PHONE_MAX = 50;

    /** @return array{ok: bool, error?: string} */
    public function handle(int $orderId, SavePayerPayload $payload): array
    {
        $email = $this->nullIfBlank($payload->email, self::EMAIL_MAX);
        if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }

        Order::query()->whereKey($orderId)->update([
            'payer_name' => $this->nullIfBlank($payload->name, self::NAME_MAX),
            'payer_email' => $email,
            'payer_phone' => $this->nullIfBlank($payload->phone, self::PHONE_MAX),
        ]);

        return ['ok' => true];
    }

    private function nullIfBlank(string $value, int $maxLength): ?string
    {
        $value = mb_substr(trim($value), 0, $maxLength);
        return $value === '' ? null : $value;
    }
}
