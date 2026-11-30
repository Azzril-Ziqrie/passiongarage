<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\StoreCustomSizePayload;

/** POST /admin/dashboard-size/custom-size — "Create Master Custom Size" (dulu action=add_custom_size). */
final class StoreCustomSizeRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'new_size_name' => ['nullable', 'string'],
            'new_sort_order' => ['nullable'],
            'product_id' => ['nullable'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => $this->sizeName() === '' ? 'Custom size name cannot be empty.' : null,
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    protected function failureRedirectUrl(): string
    {
        $productId = (int) $this->input('product_id', 0);

        return url('admin/dashboard-size') . ($productId > 0 ? '?product_id=' . $productId : '');
    }

    public function payload(): StoreCustomSizePayload
    {
        return new StoreCustomSizePayload(
            name: $this->sizeName(),
            sortOrder: (int) $this->input('new_sort_order', 10),
            selectedProductId: (int) $this->input('product_id', 0),
        );
    }

    private function sizeName(): string
    {
        return trim((string) $this->input('new_size_name', ''));
    }
}
