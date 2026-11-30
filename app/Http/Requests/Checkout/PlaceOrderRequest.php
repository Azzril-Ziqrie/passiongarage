<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\PlaceOrderPayload;

/** POST form checkout (buat order). Validasi & pesan error di App\Actions\Checkout\PlaceOrder. */
final class PlaceOrderRequest extends CheckoutFormRequest
{
    public function payload(): PlaceOrderPayload
    {
        $form = [];
        foreach (PlaceOrderPayload::FORM_FIELDS as $field) {
            $form[$field] = $this->postedString($field);
        }

        return new PlaceOrderPayload(
            mode: $this->checkoutMode(),
            form: $form,
            destinationId: $this->postedString('destination_id'),
            shippingCostIdr: $this->postedFloat('shipping_cost_idr'),
            promoCode: $this->postedRaw('promo_code'),
        );
    }
}
