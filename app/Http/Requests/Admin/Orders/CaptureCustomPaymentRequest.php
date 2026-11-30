<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\CaptureCustomPaymentPayload;

/** POST /admin/payment-capture — body JSON {reference, paypal_order_id}. */
final class CaptureCustomPaymentRequest extends AdminJsonRequest
{
    public function payload(): CaptureCustomPaymentPayload
    {
        $body = json_decode($this->getContent(), true);
        $body = is_array($body) ? $body : [];

        return new CaptureCustomPaymentPayload(
            reference: trim((string) ($body['reference'] ?? '')),
            paypalOrderId: trim((string) ($body['paypal_order_id'] ?? '')),
        );
    }

    /** @return array<string, string> */
    protected function forbiddenBody(): array
    {
        return ['status' => 'ERROR', 'error' => 'Session expired. Reload the page.'];
    }
}
