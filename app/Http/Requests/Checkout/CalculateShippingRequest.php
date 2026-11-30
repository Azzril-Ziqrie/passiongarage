<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\CalculateShippingPayload;

/** POST /config/calculate-*-shipping.php (destination, courier, weight, price). */
final class CalculateShippingRequest extends CheckoutFormRequest
{
    public function payload(): CalculateShippingPayload
    {
        $price = $this->postedString('price');

        return new CalculateShippingPayload(
            destination: $this->postedString('destination'),
            courier: $this->postedString('courier'),
            weight: $this->postedInt('weight'),
            price: ($this->request->all()['price'] ?? null) === null ? 'lowest' : $price,
        );
    }
}
