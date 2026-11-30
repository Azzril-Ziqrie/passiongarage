<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class DeleteCategoryPayload
{
    public function __construct(
        public int $categoryId,
    ) {}
}
