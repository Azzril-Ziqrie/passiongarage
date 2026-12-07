<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Checkout\FindCheckoutProductSize;
use App\Http\Payloads\Shop\SyncCartPayload;
use App\Support\Pricing;
use Illuminate\Support\Facades\DB;

/**
 * Salin keranjang lokal (localStorage) ke session('guest_cart') — format yang dibaca checkout
 * (dulu sync-cart.php). Isi lama selalu diganti supaya tidak dobel.
 */
final readonly class SyncGuestCart
{
    public const SESSION_KEY = 'guest_cart';

    public function __construct(
        private FindCheckoutProductSize $findProductSize,
        private Pricing $pricing,
    ) {}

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

        // Member checkout membaca tabel cart_items: samakan dengan isi panel yang dilihat pembeli.
        $userId = session(StartCustomerSession::SESSION_KEY . '.id');
        if ($userId !== null) {
            $this->replaceMemberCart((int) $userId, $guestCart);
        }
        return true;
    }

    /** @param list<array<string, mixed>> $items */
    private function replaceMemberCart(int $userId, array $items): void
    {
        DB::transaction(function () use ($userId, $items): void {
            $owner = ['user_id' => $userId, 'status' => AddToCart::CART_STATUS_ACTIVE];
            $cartId = (int) (DB::table('carts')->where($owner)->value('id') ?? DB::table('carts')->insertGetId($owner));
            DB::table('cart_items')->where('cart_id', $cartId)->delete();

            $quantities = [];
            foreach ($items as $item) {
                if ($item['product_size_id'] > 0 && $item['quantity'] > 0) {
                    $quantities[$item['product_size_id']] = ($quantities[$item['product_size_id']] ?? 0) + $item['quantity'];
                }
            }

            foreach ($quantities as $productSizeId => $quantity) {
                $row = $this->findProductSize->handle($productSizeId);
                if ($row === null || (int) $row['stock'] <= 0) {
                    continue;
                }
                DB::table('cart_items')->insert([
                    'cart_id'         => $cartId,
                    'product_id'      => $row['product_id'],
                    'product_size_id' => $productSizeId,
                    'quantity'        => min($quantity, (int) $row['stock']),
                    'price'           => $this->pricing->finalPrice($row),
                    'currency'        => AddToCart::CURRENCY,
                ]);
            }
        });
    }
}
