<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\RejectPaymentPayload;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /admin/reject-payment. order_id tidak valid ditangani controller ("Invalid order id.").
 */
final class RejectPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'order_id' => ['nullable'],
            'reason' => ['nullable', 'string'],
        ];
    }

    public function payload(): RejectPaymentPayload
    {
        return new RejectPaymentPayload(
            orderId: (int) $this->input('order_id', 0),
            reason: trim((string) $this->input('reason', '')),
        );
    }
}
