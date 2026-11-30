<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

use Illuminate\Http\UploadedFile;

/** Upload bukti transfer manual (payment_proof). $file null / tidak valid = upload gagal. */
final readonly class UploadPaymentProofPayload
{
    public function __construct(
        public ?UploadedFile $file,
    ) {}

    /** @return array{payment_proof: ?string} */
    public function toArray(): array
    {
        return ['payment_proof' => $this->file?->getClientOriginalName()];
    }
}
