<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\CheckoutItemPayload;

/** POST ajax_update_qty / ajax_remove_item di /checkout. */
final class CheckoutItemRequest extends CheckoutFormRequest
{
    public function payload(): CheckoutItemPayload
    {
        return new CheckoutItemPayload(
            mode: $this->checkoutMode(),
            productSizeId: $this->postedInt('product_size_id'),
            quantity: $this->postedInt('qty'),
        );
    }
}
