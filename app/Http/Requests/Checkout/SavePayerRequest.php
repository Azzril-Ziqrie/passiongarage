<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\SavePayerPayload;

/** POST save_payer di /checkout?order=… (AJAX, simpan otomatis). */
final class SavePayerRequest extends CheckoutFormRequest
{
    public function payload(): SavePayerPayload
    {
        return new SavePayerPayload(
            name: $this->postedRaw('payer_name'),
            email: $this->postedRaw('payer_email'),
            phone: $this->postedRaw('payer_phone'),
        );
    }
}
