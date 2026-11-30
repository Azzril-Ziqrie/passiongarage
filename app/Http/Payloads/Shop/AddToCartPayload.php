<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Data POST add-to-cart (sama dengan $_POST di add-to-cart.php lama, sudah di-cast ke int). */
final readonly class AddToCartPayload
{
    public function __construct(
        public int $productId,
        public int $productSizeId,
        public int $quantity,
    ) {}
}
