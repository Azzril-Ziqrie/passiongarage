<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\DeleteCategoryPayload;

/** POST /admin/dashboard-categories/delete — hapus kategori (dulu action=delete_category). */
final class DeleteCategoryRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => (int) $this->input('category_id', 0) <= 0 ? 'Error: Invalid category.' : null,
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    protected function failureRedirectUrl(): string
    {
        return url('admin/dashboard-categories');
    }

    public function payload(): DeleteCategoryPayload
    {
        return new DeleteCategoryPayload(
            categoryId: (int) $this->input('category_id', 0),
        );
    }
}
