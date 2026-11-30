<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class UpdateProductSizesPayload
{
    /**
     * @param array<int, int>  $stockBySize   size_id => stok (sudah min 0)
     * @param array<int, bool> $activeBySize  size_id => true untuk ukuran yang dicentang "Enable size"
     */
    public function __construct(
        public int $productId,
        public array $stockBySize,
        public array $activeBySize,
    ) {}
}
