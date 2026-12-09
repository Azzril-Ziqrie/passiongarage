<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\CategoryPayload;

/** POST /admin/dashboard-categories/update — simpan modal Edit Category (dulu action=edit_category). */
final class UpdateCategoryRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable'],
            'name' => ['nullable', 'string'],
            'slug' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'integer'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => (int) $this->input('category_id', 0) <= 0 ? 'Error: Invalid category.' : null,
            fn (): ?string => $this->text('name') === '' || $this->text('slug') === ''
                ? 'Error: Name and Slug are required.'
                : null,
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

    public function payload(): CategoryPayload
    {
        return new CategoryPayload(
            categoryId: (int) $this->input('category_id', 0),
            name: $this->text('name'),
            slug: $this->text('slug'),
            hasSize: $this->has('has_size'),
            parentId: (int) $this->input('parent_id', 0) ?: null,
            navSection: $this->has('nav_section'),
        );
    }

    private function text(string $key): string
    {
        return trim((string) $this->input($key, ''));
    }
}
