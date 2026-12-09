<?php

declare(strict_types=1);

namespace App\Actions\Admin\Orders;

use App\Actions\CustomPayments\CreateCustomPayment as CreatePendingCustomPayment;
use App\Http\Payloads\Admin\Orders\CreateCustomPaymentPayload;

/** Buat pembayaran manual pending dari form /admin/payments (dulu cpCreate() di admin/payments.php). */
final readonly class CreateCustomPayment
{
    public function __construct(
        private CreatePendingCustomPayment $createPendingCustomPayment,
    ) {}

    /**
     * @return array{0: array<string, mixed>|null, 1: string|null} [baris, pesan error]
     */
    public function handle(CreateCustomPaymentPayload $payload): array
    {
        return $this->createPendingCustomPayment->handle(
            $payload->title,
            $payload->amount(),
            $payload->currency,
            $payload->payerInput(),
            $payload->shipping,
            $payload->notes,
        );
    }
}