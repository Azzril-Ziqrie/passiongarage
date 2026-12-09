<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

/** Isian form kategori (tambah: categoryId = 0; edit: categoryId > 0). */
final readonly class CategoryPayload
{
    public function __construct(
        public int $categoryId,
        public string $name,
        public string $slug,
        public bool $hasSize,
        public ?int $parentId = null,
        public bool $navSection = false,
    ) {}

    /** @return array{parent_id: ?int, name: string, slug: string, has_size: int, nav_section: int} */
    public function toArray(): array
    {
        return [
            'parent_id' => $this->parentId,
            'name' => $this->name,
            'slug' => $this->slug,
            'has_size' => $this->hasSize ? 1 : 0,
            'nav_section' => $this->navSection ? 1 : 0,
        ];
    }
}
