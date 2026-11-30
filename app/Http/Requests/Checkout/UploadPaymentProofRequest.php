<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\UploadPaymentProofPayload;
use Illuminate\Http\UploadedFile;

/** POST payment_proof (multipart) di /checkout?order=…. Jenis file dicek di Action (pesan sama dengan versi lama). */
final class UploadPaymentProofRequest extends CheckoutFormRequest
{
    public function payload(): UploadPaymentProofPayload
    {
        $file = $this->file('payment_proof');
        return new UploadPaymentProofPayload(file: $file instanceof UploadedFile ? $file : null);
    }
}
