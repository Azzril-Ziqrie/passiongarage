<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Semua kategori (name, slug) urut id. (dulu fetchCategories() di includes/catalog.php)
 * Dipakai menu storefront dan bar kategori.
 */
final readonly class FetchCategories
{
    /** @return array<int, array{name: string, slug: string}> */
    public function handle(): array
    {
        try {
            return DB::table('categories')
                ->select(['name', 'slug'])
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        } catch (Throwable $e) {
            Log::error('[catalog] Categories query failed: '.$e->getMessage());

            return [];
        }
    }
}
