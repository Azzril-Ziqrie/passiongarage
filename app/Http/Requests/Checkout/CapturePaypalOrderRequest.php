<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkout;

use App\Http\Payloads\Checkout\CapturePaypalOrderPayload;

/** POST /paypal-capture-order.php dengan body JSON (dulu json_decode(php://input)). */
final class CapturePaypalOrderRequest extends CheckoutFormRequest
{
    public function payload(): CapturePaypalOrderPayload
    {
        $input = json_decode($this->getContent(), true);
        $input = is_array($input) ? $input : [];

        return new CapturePaypalOrderPayload(
            orderNumber: is_scalar($input['order_number'] ?? null) ? trim((string) $input['order_number']) : '',
            paypalOrderId: is_scalar($input['paypal_order_id'] ?? null) ? trim((string) $input['paypal_order_id']) : '',
        );
    }
}
