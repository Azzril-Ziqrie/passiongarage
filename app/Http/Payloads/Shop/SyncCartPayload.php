<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/**
 * Isi keranjang lokal (localStorage) yang dikirim site.js sebelum ke checkout.
 * $items null = cart_data tidak ada / bukan JSON array.
 */
final readonly class SyncCartPayload
{
    /** @param array<int|string, mixed>|null $items */
    public function __construct(
        public ?array $items,
    ) {}
}
