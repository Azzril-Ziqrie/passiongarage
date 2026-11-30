<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Http\Payloads\Checkout\CheckoutItemPayload;
use Illuminate\Support\Facades\DB;

/** AJAX: hapus satu barang dari checkout (buy now → kosongkan session buy_now). Selalu {success: true} seperti versi lama. */
final readonly class RemoveCheckoutItem
{
    public function handle(CheckoutItemPayload $payload, ?int $userId): void
    {
        $productSizeId = $payload->productSizeId;
        if ($productSizeId <= 0) {
            return;
        }

        if ($payload->mode === CheckoutMode::BuyNow) {
            session()->forget('buy_now');
            return;
        }

        if ($userId !== null) {
            $cartId = DB::table('carts')->where('user_id', $userId)->where('status', 'active')->value('id');
            if ($cartId !== null) {
                DB::table('cart_items')->where('cart_id', $cartId)->where('product_size_id', $productSizeId)->delete();
            }
            return;
        }

        $cart = session('guest_cart');
        if (is_array($cart)) {
            $cart = array_values(array_filter(
                $cart,
                static fn (mixed $cartItem): bool => (int) ($cartItem['product_size_id'] ?? 0) !== $productSizeId,
            ));
            session()->put('guest_cart', $cart);
        }
    }
}
