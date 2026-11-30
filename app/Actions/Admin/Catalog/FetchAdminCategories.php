<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Category;

/** Semua kategori untuk tabel "Existing Categories" (id terbaru dulu). */
final readonly class FetchAdminCategories
{
    /** @return list<array{id: int, name: string, slug: string, has_size: bool, created_at: string}> */
    public function handle(): array
    {
        return Category::query()->toBase()
            ->select(['id', 'name', 'slug', 'has_size', 'created_at'])
            ->orderByDesc('id')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'slug' => (string) $row->slug,
                'has_size' => (int) $row->has_size === 1,
                'created_at' => (string) $row->created_at,
            ])
            ->all();
    }
}
