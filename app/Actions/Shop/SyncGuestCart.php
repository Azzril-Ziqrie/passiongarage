<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Http\Payloads\Shop\SyncCartPayload;

/**
 * Salin keranjang lokal (localStorage) ke session('guest_cart') — format yang dibaca checkout
 * (dulu sync-cart.php). Isi lama selalu diganti supaya tidak dobel.
 */
final readonly class SyncGuestCart
{
    public const SESSION_KEY = 'guest_cart';

    /** @return bool false bila cart_data tidak ada / bukan JSON array (session tidak diubah). */
    public function handle(SyncCartPayload $payload): bool
    {
        if ($payload->items === null) {
            return false;
        }

        $guestCart = [];
        foreach ($payload->items as $item) {
            $item = is_array($item) ? $item : [];
            $guestCart[] = [
                'product_id'      => (int) ($item['id'] ?? 0),
                'product_size_id' => (int) ($item['size_id'] ?? 0),
                'slug'            => is_scalar($item['slug'] ?? null) ? (string) $item['slug'] : '',
                'quantity'        => (int) ($item['qty'] ?? 1),
                'currency'        => 'USD',
            ];
        }

        session([self::SESSION_KEY => $guestCart]);
        return true;
    }
}
