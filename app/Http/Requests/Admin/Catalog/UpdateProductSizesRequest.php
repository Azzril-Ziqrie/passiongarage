<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\UpdateProductSizesPayload;

/** POST /admin/dashboard-size — "Save Size Setup" untuk produk terpilih (dulu action=update_product_sizes). */
final class UpdateProductSizesRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable'],
            'stock' => ['nullable', 'array'],
            'is_active' => ['nullable', 'array'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => (int) $this->input('product_id', 0) <= 0 ? 'Please select a product first.' : null,
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    protected function failureRedirectUrl(): string
    {
        return url('admin/dashboard-size');
    }

    public function payload(): UpdateProductSizesPayload
    {
        $stockBySize = [];
        foreach ((array) $this->input('stock', []) as $sizeId => $stock) {
            $stockBySize[(int) $sizeId] = max(0, (int) $stock);
        }

        $activeBySize = [];
        foreach (array_keys((array) $this->input('is_active', [])) as $sizeId) {
            $activeBySize[(int) $sizeId] = true;
        }

        return new UpdateProductSizesPayload(
            productId: (int) $this->input('product_id', 0),
            stockBySize: $stockBySize,
            activeBySize: $activeBySize,
        );
    }
}
