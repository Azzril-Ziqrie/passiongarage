<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\UpdateProductSortPayload;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** Simpan urutan produk hasil drag & drop (dulu admin/update_sort.php). Satu transaksi: semua atau tidak sama sekali. */
final readonly class UpdateProductSortOrder
{
    public function handle(UpdateProductSortPayload $payload): void
    {
        DB::transaction(function () use ($payload): void {
            foreach ($payload->productIds as $index => $productId) {
                Product::query()->whereKey($productId)->update(['sort_order' => $index + 1]);
            }
        });
    }
}
