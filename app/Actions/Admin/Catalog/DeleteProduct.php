<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\DeleteProductPayload;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Hapus produk beserta gambar detail & baris ukurannya (dulu ?delete=ID di admin/dashboard-product.php). File gambar tidak dihapus. */
final readonly class DeleteProduct
{
    public function handle(DeleteProductPayload $payload): void
    {
        try {
            DB::transaction(function () use ($payload): void {
                ProductImage::query()->where('product_id', $payload->productId)->delete();
                ProductSize::query()->where('product_id', $payload->productId)->delete();
                Product::query()->whereKey($payload->productId)->delete();
            });
        } catch (Throwable $e) {
            throw new CatalogActionException('Failed to delete product: ' . $e->getMessage(), 0, $e);
        }
    }
}
