<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\UpdateProductSizesPayload;
use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Size;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Simpan stok & status per ukuran untuk satu produk (panel kiri Manage Sizes).
 * Hanya menyentuh varian tanpa warna (color_name = ''); ukuran yang belum punya baris dibuat.
 * Ukuran yang tidak ada di form tersimpan dengan stok 0 dan nonaktif (sama seperti versi lama).
 */
final readonly class UpdateProductSizes
{
    public function handle(UpdateProductSizesPayload $payload): void
    {
        try {
            DB::transaction(function () use ($payload): void {
                $sizeIds = Size::query()->orderBy('sort_order')->orderBy('name')->pluck('id');

                if (!Product::query()->whereKey($payload->productId)->exists()) {
                    throw new RuntimeException('Selected product was not found.');
                }

                foreach ($sizeIds as $sizeId) {
                    $sizeId = (int) $sizeId;
                    $values = [
                        'stock' => $payload->stockBySize[$sizeId] ?? 0,
                        'is_active' => isset($payload->activeBySize[$sizeId]) ? 1 : 0,
                    ];

                    $existingId = ProductSize::query()
                        ->where('product_id', $payload->productId)
                        ->where('size_id', $sizeId)
                        ->where('color_name', '')
                        ->value('id');

                    if ($existingId !== null) {
                        ProductSize::query()->whereKey($existingId)->update($values);
                    } else {
                        ProductSize::query()->insert([
                            'product_id' => $payload->productId,
                            'size_id' => $sizeId,
                        ] + $values);
                    }
                }
            });
        } catch (Throwable $e) {
            throw new CatalogActionException('Failed to update product sizes: ' . $e->getMessage(), 0, $e);
        }
    }
}
