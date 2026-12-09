<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Support\CategoryTree;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Semua kategori dalam urutan pohon (lihat CategoryTree::flatten). (dulu fetchCategories() di includes/catalog.php)
 * Dipakai menu storefront dan bar kategori.
 */
final readonly class FetchCategories
{
    /** @return array<int, array{id: int, parent_id: ?int, name: string, slug: string, nav_section: int, show_in_bar: int, depth: int, path: string}> */
    public function handle(): array
    {
        try {
            return CategoryTree::flatten(DB::table('categories')
                ->select(['id', 'parent_id', 'name', 'slug', 'nav_section', 'show_in_bar'])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all());
        } catch (Throwable $e) {
            Log::error('[catalog] Categories query failed: '.$e->getMessage());

            return [];
        }
    }
}
