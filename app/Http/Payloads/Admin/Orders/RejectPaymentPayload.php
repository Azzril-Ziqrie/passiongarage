<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class RejectPaymentPayload
{
    public const DEFAULT_REASON = 'Payment proof rejected by admin.';

    public function __construct(
        public int $orderId,
        public string $reason,
    ) {}

    /** Alasan yang disimpan: isian admin, atau teks bawaan kalau kosong. */
    public function effectiveReason(): string
    {
        return $this->reason !== '' ? $this->reason : self::DEFAULT_REASON;
    }

    /** @return array{order_id: int, reason: string} */
    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'reason' => $this->reason,
        ];
    }
}
