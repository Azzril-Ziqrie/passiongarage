<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\CreateCustomPaymentOrderPayload;

/** POST /admin/payment-create-order?ref=REFERENCE */
final class CreateCustomPaymentOrderRequest extends AdminJsonRequest
{
    public function payload(): CreateCustomPaymentOrderPayload
    {
        return new CreateCustomPaymentOrderPayload(
            reference: trim((string) $this->query('ref', '')),
        );
    }

    /** @return array<string, string> */
    protected function forbiddenBody(): array
    {
        return ['error' => 'Session expired. Reload the page.'];
    }
}
