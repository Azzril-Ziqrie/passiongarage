<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

/** Ringkasan barang checkout: subtotal (USD) dan berat total. (dulu cartTotalWeightGram() + loop subtotal) */
final readonly class CheckoutCart
{
    /** Berat yang dipakai bila products.weight_gram kosong/0. */
    public const DEFAULT_ITEM_WEIGHT_GRAM = 1000;

    /** @param list<array<string, mixed>> $items */
    public static function subtotal(array $items): float
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['line_total'];
        }
        return $subtotal;
    }

    /**
     * Total berat keranjang (gram) = Σ berat produk × qty. Berat kosong/0 dianggap 1000 g.
     * @param list<array<string, mixed>> $items
     */
    public static function totalWeightGram(array $items): int
    {
        $total = 0;
        foreach ($items as $item) {
            $weight = (int) ($item['weight_gram'] ?? 0);
            $total += (int) ($item['quantity'] ?? 0) * ($weight > 0 ? $weight : self::DEFAULT_ITEM_WEIGHT_GRAM);
        }
        return $total;
    }
}
