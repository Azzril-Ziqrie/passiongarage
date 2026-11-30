<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\StartKaseraPaymentPayload;

/** POST kasera_method di /checkout?order=… (QRIS / Virtual Account / halaman Kasera). */
final class StartKaseraPaymentRequest extends CheckoutFormRequest
{
    public function payload(): StartKaseraPaymentPayload
    {
        return new StartKaseraPaymentPayload(method: $this->postedRaw('kasera_method'));
    }
}
