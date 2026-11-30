<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class SendResiPayload
{
    public function __construct(
        public string $search,
        public string $selectedOrder,
        public string $trackingNumber,
        public string $customCourier,
        public string $customService,
        public bool $sendTracking,
    ) {}

    /** @return array<string, string|bool> */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'selected_order' => $this->selectedOrder,
            'tracking_number' => $this->trackingNumber,
            'custom_courier' => $this->customCourier,
            'custom_service' => $this->customService,
            'send_tracking' => $this->sendTracking,
        ];
    }
}
