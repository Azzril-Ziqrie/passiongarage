<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Orders;

final readonly class CreateCustomPaymentPayload
{
    public function __construct(
        public string $title,
        public string $amountInput,
        public string $currency,
        public string $payerName,
        public string $payerEmail,
        public string $payerPhone,
        public string $shipping = 'dhl',
        public string $notes = '',
    ) {}

    /** Nominal seperti versi lama: (float) str_replace(',', '', amount). */
    public function amount(): float
    {
        return (float) str_replace(',', '', $this->amountInput);
    }

    /** Isian pembayar mentah (dibersihkan oleh CreateCustomPayment). @return array<string, string> */
    public function payerInput(): array
    {
        return [
            'payer_name' => $this->payerName,
            'payer_email' => $this->payerEmail,
            'payer_phone' => $this->payerPhone,
        ];
    }

    /** Nilai form untuk diisi ulang saat ada error. @return array<string, string> */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'amount' => $this->amountInput,
            'currency' => $this->currency,
            'shipping' => $this->shipping,
            'notes' => $this->notes,
        ] + $this->payerInput();
    }
}
