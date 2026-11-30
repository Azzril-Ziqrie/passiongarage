<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Size;

/** Pastikan ukuran bawaan ada di master sizes (dulu dijalankan tiap kali admin/dashboard-size.php dibuka). */
final readonly class EnsureDefaultSizes
{
    private const DEFAULT_SIZES = [
        ['name' => 'X-Small', 'sort_order' => 1],
        ['name' => 'Small', 'sort_order' => 2],
        ['name' => 'Medium', 'sort_order' => 3],
        ['name' => 'Large', 'sort_order' => 4],
        ['name' => 'X-Large', 'sort_order' => 5],
        ['name' => 'XX-Large', 'sort_order' => 6],
        ['name' => 'One Size', 'sort_order' => 99],
    ];

    public function handle(): void
    {
        foreach (self::DEFAULT_SIZES as $size) {
            if (!Size::query()->where('name', $size['name'])->exists()) {
                Size::query()->insert($size);
            }
        }
    }
}
