<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;

/** Daftar produk untuk halaman urutan (admin_products): urut sort_order lalu id terbaru. */
final readonly class FetchSortableProducts
{
    /** @return list<array{id: int, name: string, thumb_url: string, is_active: bool}> */
    public function handle(): array
    {
        return Product::query()
            ->toBase()
            ->select(['id', 'name', 'thumbnail', 'is_active'])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(static function (object $row): array {
                $thumbnail = trim((string) $row->thumbnail);

                return [
                    'id' => (int) $row->id,
                    'name' => (string) $row->name,
                    // Thumbnail kosong → placeholder; path DB "assets/…" (dengan/tanpa "/" di depan) → URL publik.
                    'thumb_url' => $thumbnail === ''
                        ? asset('assets/images/placeholder.png')
                        : asset(ltrim($thumbnail, '/')),
                    'is_active' => (int) $row->is_active === 1,
                ];
            })
            ->all();
    }
}
