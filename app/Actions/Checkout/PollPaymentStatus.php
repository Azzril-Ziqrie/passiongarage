<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Services\KaseraClient;

/**
 * Polling status pembayaran dari halaman QRIS/VA (?status=1). Dengan ?sync=1 juga menanyakan status ke Kasera
 * langsung (cadangan bila webhook terlambat). JSON: {status: "<payment_status>"}.
 */
final readonly class PollPaymentStatus
{
    public function __construct(
        private KaseraClient $kasera,
    ) {}

    /**
     * @param array<string, mixed> $order
     * @return array{status: string}
     */
    public function handle(array $order, bool $sync): array
    {
        $status = strtolower((string) $order['payment_status']);
        if ($sync) {
            $status = $this->kasera->syncOrderStatus($order);
        }
        return ['status' => $status];
    }
}
