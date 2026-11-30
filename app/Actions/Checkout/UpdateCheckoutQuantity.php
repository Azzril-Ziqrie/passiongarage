<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Http\Payloads\Checkout\CheckoutItemPayload;
use Illuminate\Support\Facades\DB;

/**
 * AJAX: ubah jumlah satu barang langsung di halaman checkout (buy now / keranjang member / keranjang tamu).
 * Mengembalikan JSON yang sama persis dengan versi lama (success, new_qty, new_line_total, new_subtotal, new_total_weight).
 */
final readonly class UpdateCheckoutQuantity
{
    public function __construct(
        private FindCheckoutProductSize $findProductSize,
        private LoadCheckoutItems $loadItems,
    ) {}

    /** @return array<string, mixed> */
    public function handle(CheckoutItemPayload $payload, ?int $userId): array
    {
        $productSizeId = $payload->productSizeId;
        $newQuantity = $payload->quantity;

        if ($productSizeId <= 0 || $newQuantity < 1) {
            return ['success' => false, 'message' => 'Invalid quantity.'];
        }

        $row = $this->findProductSize->handle($productSizeId);
        if (!$row || $row['stock'] < $newQuantity) {
            return ['success' => false, 'message' => 'Max stock is ' . ($row['stock'] ?? 0)];
        }

        if ($payload->mode === CheckoutMode::BuyNow) {
            $buyNow = session('buy_now');
            if (is_array($buyNow) && (int) ($buyNow['product_size_id'] ?? 0) === $productSizeId) {
                session()->put('buy_now.quantity', $newQuantity);
            }
        } elseif ($userId !== null) {
            $cartId = DB::table('carts')->where('user_id', $userId)->where('status', 'active')->value('id');
            if ($cartId !== null) {
                DB::table('cart_items')
                    ->where('cart_id', $cartId)
                    ->where('product_size_id', $productSizeId)
                    ->update(['quantity' => $newQuantity]);
            }
        } else {
            $cart = session('guest_cart');
            if (is_array($cart)) {
                foreach ($cart as &$cartItem) {
                    if ((int) ($cartItem['product_size_id'] ?? 0) === $productSizeId) {
                        $cartItem['quantity'] = $newQuantity;
                        break;
                    }
                }
                unset($cartItem);
                session()->put('guest_cart', $cart);
            }
        }

        $items = $this->loadItems->handle($payload->mode, $userId);

        $newSubtotal = 0.0;
        $newLineTotal = 0.0;
        foreach ($items as $item) {
            $newSubtotal += (float) $item['line_total'];
            if ((int) $item['product_size_id'] === $productSizeId) {
                $newLineTotal = (float) $item['line_total'];
            }
        }

        return [
            'success' => true,
            'new_qty' => $newQuantity,
            'new_line_total' => $newLineTotal,
            'new_subtotal' => $newSubtotal,
            'new_total_weight' => CheckoutCart::totalWeightGram($items),
        ];
    }
}
