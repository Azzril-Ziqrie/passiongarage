<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\CategoryPayload;
use App\Models\Category;
use Throwable;

final readonly class UpdateCategory
{
    public function handle(CategoryPayload $payload): void
    {
        try {
            Category::query()->whereKey($payload->categoryId)->update($payload->toArray());
        } catch (Throwable $e) {
            throw new CatalogActionException(
                'Error: Could not update category. The slug might already be used by another category.',
                0,
                $e,
            );
        }
    }
}
