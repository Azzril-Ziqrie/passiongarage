<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class StoreCustomSizePayload
{
    public function __construct(
        public string $name,
        public int $sortOrder,
        /** Produk yang sedang dipilih di panel kiri (0 = belum ada), supaya pilihan tetap setelah simpan. */
        public int $selectedProductId,
    ) {}
}
