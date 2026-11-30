<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Http\Payloads\Admin\Orders\SendResiPayload;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /admin/send-resi: pilih order / refresh preview / kirim email resi (tombol send_tracking).
 * Field kosong ditangani action dengan pesan lama ("Please select an order first." dst).
 */
final class SendResiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'selected_order' => ['nullable', 'string'],
            'tracking_number' => ['nullable', 'string'],
            'custom_courier' => ['nullable', 'string'],
            'custom_service' => ['nullable', 'string'],
        ];
    }

    public function payload(): SendResiPayload
    {
        // Sama dengan versi lama: GET search/order dipakai kalau POST tidak mengirimnya.
        return new SendResiPayload(
            search: trim((string) ($this->query('search') ?? $this->post('search') ?? '')),
            selectedOrder: trim((string) ($this->post('selected_order') ?? $this->query('order') ?? '')),
            trackingNumber: trim((string) $this->post('tracking_number', '')),
            customCourier: trim((string) $this->post('custom_courier', '')),
            customService: trim((string) $this->post('custom_service', '')),
            sendTracking: $this->request->has('send_tracking'),
        );
    }
}
