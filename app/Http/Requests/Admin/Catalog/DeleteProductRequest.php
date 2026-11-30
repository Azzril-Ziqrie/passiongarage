<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\DeleteProductPayload;

/** POST /admin/dashboard-product/delete — tombol Delete di tabel Recent Products. */
final class DeleteProductRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer'],
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    public function payload(): DeleteProductPayload
    {
        return new DeleteProductPayload(
            productId: (int) $this->input('product_id', 0),
        );
    }
}
