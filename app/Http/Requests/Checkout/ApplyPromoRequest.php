<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\ApplyPromoPayload;

/** POST ajax_apply_promo di /checkout. */
final class ApplyPromoRequest extends CheckoutFormRequest
{
    public function payload(): ApplyPromoPayload
    {
        return new ApplyPromoPayload(
            mode: $this->checkoutMode(),
            promoCode: $this->postedRaw('promo_code'),
            shippingUsd: max(0.0, $this->postedFloat('shipping_usd')),
        );
    }
}
