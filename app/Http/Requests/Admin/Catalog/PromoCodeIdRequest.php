<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\PromoCodeIdPayload;

/** POST /admin/promo-codes/toggle dan /admin/promo-codes/delete — tombol per baris kode promo. */
final class PromoCodeIdRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['nullable'],
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    public function payload(): PromoCodeIdPayload
    {
        return new PromoCodeIdPayload(
            id: (int) $this->input('id', 0),
        );
    }
}
