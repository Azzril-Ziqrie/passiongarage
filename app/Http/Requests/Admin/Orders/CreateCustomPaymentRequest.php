<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\CreateCustomPaymentPayload;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /admin/payments (form "New payment"). Aturan isi (judul, nominal, mata uang, email)
 * dicek oleh CreateCustomPayment supaya pesan error & isian form tampil seperti versi lama.
 */
final class CreateCustomPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string'],
            'amount' => ['nullable', 'string'],
            'currency' => ['nullable', 'string'],
            'payer_name' => ['nullable', 'string'],
            'payer_email' => ['nullable', 'string'],
            'payer_phone' => ['nullable', 'string'],
            'shipping' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function payload(): CreateCustomPaymentPayload
    {
        return new CreateCustomPaymentPayload(
            title: (string) $this->input('title', ''),
            amountInput: (string) $this->input('amount', '0'),
            currency: (string) $this->input('currency', 'USD'),
            payerName: (string) $this->input('payer_name', ''),
            payerEmail: (string) $this->input('payer_email', ''),
            payerPhone: (string) $this->input('payer_phone', ''),
            shipping: (string) $this->input('shipping', 'dhl'),
            notes: (string) $this->input('notes', ''),
        );
    }
}
