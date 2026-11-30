<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\CreatePaypalOrderPayload;

/** POST /paypal-create-order.php?order=… — nomor order dari query, cadangan dari body (seperti $_GET ?? $_POST). */
final class CreatePaypalOrderRequest extends CheckoutFormRequest
{
    public function payload(): CreatePaypalOrderPayload
    {
        $fromQuery = $this->query->all()['order'] ?? null;
        $value = $fromQuery ?? ($this->request->all()['order'] ?? '');
        return new CreatePaypalOrderPayload(orderNumber: is_scalar($value) ? trim((string) $value) : '');
    }
}
