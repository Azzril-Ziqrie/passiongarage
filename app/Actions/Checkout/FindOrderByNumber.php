<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Models\Order;

/** Baris orders (semua kolom) berdasarkan order_number, atau null. (dulu SELECT * FROM orders WHERE order_number = :n) */
final readonly class FindOrderByNumber
{
    /** @return array<string, mixed>|null */
    public function handle(string $orderNumber): ?array
    {
        if ($orderNumber === '') {
            return null;
        }
        $order = Order::query()->where('order_number', $orderNumber)->first();
        return $order?->getAttributes();
    }
}
