<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\ApprovePaymentPayload;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /admin/approve-payment. Validasi longgar: order_id tidak valid ditangani controller
 * ("Invalid order id.") persis seperti versi lama.
 */
final class ApprovePaymentRequest extends FormRequest
{
    private const FALLBACK_ADMIN_ID = 1;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'order_id' => ['nullable'],
        ];
    }

    public function payload(): ApprovePaymentPayload
    {
        $adminId = (int) $this->session()->get('admin.id', 0);

        return new ApprovePaymentPayload(
            orderId: (int) $this->input('order_id', 0),
            adminId: $adminId > 0 ? $adminId : self::FALLBACK_ADMIN_ID,
        );
    }
}
