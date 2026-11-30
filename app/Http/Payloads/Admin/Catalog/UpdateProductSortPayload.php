<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class UpdateProductSortPayload
{
    /** @param list<int> $productIds Urutan baru; indeks 0 menjadi sort_order 1, dst. */
    public function __construct(
        public array $productIds,
    ) {}
}
