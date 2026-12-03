<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\CategoryPayload;
use App\Models\Category;
use App\Support\CategoryTree;
use Throwable;

final readonly class CreateCategory
{
    public function handle(CategoryPayload $payload): void
    {
        $all = Category::query()->toBase()->get(['id', 'parent_id', 'name'])->map(static fn (object $r): array => (array) $r)->all();
        if ($error = CategoryTree::parentError($all, 0, $payload->parentId)) {
            throw new CatalogActionException($error);
        }

        try {
            Category::query()->insert($payload->toArray());
        } catch (Throwable $e) {
            throw new CatalogActionException('Error: Could not add category. The slug might already exist.', 0, $e);
        }
    }
}
