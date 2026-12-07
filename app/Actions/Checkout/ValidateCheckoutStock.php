<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use RuntimeException;

/** Cek ulang stok tiap barang sebelum order dibuat; melempar pesan untuk pembeli. (dulu validateCheckoutStock()) */
final readonly class ValidateCheckoutStock
{
    public function __construct(
        private FindCheckoutProductSize $findProductSize,
    ) {}

    /**
     * @param list<array<string, mixed>> $cartItems
     * @throws RuntimeException
     */
    public function handle(array $cartItems): void
    {
        $requested = [];
        foreach ($cartItems as $item) {
            $productSizeId = (int) ($item['product_size_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            if ($productSizeId <= 0 || $quantity <= 0) {
                throw new RuntimeException('Invalid checkout item detected.');
            }
            $row = $this->findProductSize->handle($productSizeId);
            if (!$row) {
                throw new RuntimeException('Selected size no longer available for ' . $item['name'] . '.');
            }
            $requested[$productSizeId] = ($requested[$productSizeId] ?? 0) + $quantity;
            if ((int) $row['stock'] < $requested[$productSizeId]) {
                throw new RuntimeException('Stock not enough for ' . $item['name'] . '.');
            }
        }
    }
}
