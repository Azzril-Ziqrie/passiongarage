<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Data POST buy-now. $quantity sudah minimal 1 (max(1, …) seperti versi lama). */
final readonly class BuyNowPayload
{
    public function __construct(
        public int $productId,
        public int $productSizeId,
        public int $quantity,
    ) {}
}
