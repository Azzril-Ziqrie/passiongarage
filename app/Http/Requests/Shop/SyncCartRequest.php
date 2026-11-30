<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\SyncCartPayload;

final class SyncCartRequest extends ShopFormRequest
{
    public function payload(): SyncCartPayload
    {
        $raw = $this->request->all()['cart_data'] ?? null;
        if (!$this->isMethod('POST') || !is_string($raw)) {
            return new SyncCartPayload(items: null);
        }

        $decoded = json_decode($raw, true);
        return new SyncCartPayload(items: is_array($decoded) ? $decoded : null);
    }
}
