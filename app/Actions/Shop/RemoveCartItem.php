<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Http\Payloads\Shop\RemoveCartItemPayload;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Hapus satu baris dari keranjang aktif milik pelanggan (form "Remove" di halaman cart).
 *
 * @return array{message: string, error: string} pesan untuk halaman cart (sama dengan versi lama)
 */
final readonly class RemoveCartItem
{
    public function handle(int $userId, RemoveCartItemPayload $payload): array
    {
        if (!$payload->isRemoveItem()) {
            return ['message' => '', 'error' => ''];
        }
        if ($payload->cartItemId <= 0) {
            return ['message' => '', 'error' => 'Invalid cart item.'];
        }

        try {
            $deleted = DB::table('cart_items as ci')
                ->join('carts as c', 'c.id', '=', 'ci.cart_id')
                ->where('ci.id', $payload->cartItemId)
                ->where('c.user_id', $userId)
                ->where('c.status', AddToCart::CART_STATUS_ACTIVE)
                ->delete();
        } catch (Throwable $e) {
            report($e);

            return ['message' => '', 'error' => 'Failed to remove item. Please try again.'];
        }

        return $deleted > 0
            ? ['message' => 'Item removed from cart.', 'error' => '']
            : ['message' => '', 'error' => 'Cart item was not found.'];
    }
}
