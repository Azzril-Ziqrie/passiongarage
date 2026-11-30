<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\CategoryPayload;
use App\Models\Category;
use Throwable;

final readonly class CreateCategory
{
    public function handle(CategoryPayload $payload): void
    {
        try {
            Category::query()->insert($payload->toArray());
        } catch (Throwable $e) {
            throw new CatalogActionException('Error: Could not add category. The slug might already exist.', 0, $e);
        }
    }
}
