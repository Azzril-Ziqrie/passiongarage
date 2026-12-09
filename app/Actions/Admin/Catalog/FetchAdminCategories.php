<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Category;
use App\Support\CategoryTree;

/** Semua kategori untuk tabel "Existing Categories", urutan pohon (induk diikuti anaknya). */
final readonly class FetchAdminCategories
{
    /** @return list<array{id: int, parent_id: ?int, name: string, slug: string, has_size: bool, nav_section: bool, show_in_bar: bool, created_at: string, depth: int, path: string}> */
    public function handle(): array
    {
        return CategoryTree::flatten(Category::query()->toBase()
            ->select(['id', 'parent_id', 'name', 'slug', 'has_size', 'nav_section', 'show_in_bar', 'sort_order', 'created_at'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'parent_id' => $row->parent_id === null ? null : (int) $row->parent_id,
                'name' => (string) $row->name,
                'slug' => (string) $row->slug,
                'has_size' => (int) $row->has_size === 1,
                'nav_section' => (int) $row->nav_section === 1,
                'show_in_bar' => (int) $row->show_in_bar === 1,
                'sort_order' => (int) $row->sort_order,
                'created_at' => (string) $row->created_at,
            ])
            ->all());
    }
}
