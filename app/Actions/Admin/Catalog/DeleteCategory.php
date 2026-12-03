<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\DeleteCategoryPayload;
use App\Models\Category;
use App\Models\Product;
use Throwable;

/** Hapus kategori; ditolak bila masih ada produk di dalamnya. */
final readonly class DeleteCategory
{
    public function handle(DeleteCategoryPayload $payload): void
    {
        $productCount = Product::query()->where('category_id', $payload->categoryId)->count();
        if ($productCount > 0) {
            throw new CatalogActionException(
                "Error: Cannot delete category, it still has {$productCount} product(s). Move or delete them first.",
            );
        }

        if (Category::query()->where('parent_id', $payload->categoryId)->exists()) {
            throw new CatalogActionException('Error: Cannot delete category, it still has sub categories. Move or delete them first.');
        }

        try {
            Category::query()->whereKey($payload->categoryId)->delete();
        } catch (Throwable $e) {
            throw new CatalogActionException('Error: Could not delete category.', 0, $e);
        }
    }
}
