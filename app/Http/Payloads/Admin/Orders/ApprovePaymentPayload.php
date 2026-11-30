<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class ApprovePaymentPayload
{
    public function __construct(
        public int $orderId,
        public int $adminId,
    ) {}

    /** @return array{order_id: int, admin_id: int} */
    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'admin_id' => $this->adminId,
        ];
    }
}
