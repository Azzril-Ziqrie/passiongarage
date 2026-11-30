<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Services\CurrencyService;

/**
 * Tautan checkout tamu (?guest=1&product=<slug>&size_id=<id>&qty=<n>): masukkan barang itu ke session guest_cart
 * (qty dibatasi stok, digabung bila varian sama sudah ada). (dulu seedGuestCartFromQuery())
 */
final readonly class SeedGuestCartFromQuery
{
    public function __construct(
        private FindCheckoutProductSize $findProductSize,
    ) {}

    public function handle(string $guestFlag, string $productSlug, int $sizeId, int $quantity): void
    {
        if ($guestFlag !== '1') {
            return;
        }
        $productSlug = trim($productSlug);
        $currency = CurrencyService::BASE_CURRENCY;
        if ($productSlug === '' || $sizeId <= 0 || $quantity <= 0) {
            return;
        }
        $row = $this->findProductSize->handle($sizeId, $productSlug);
        if (!$row || (int) $row['stock'] <= 0) {
            return;
        }
        $stock = (int) $row['stock'];
        $quantity = min($quantity, $stock);

        $cart = session('guest_cart');
        if (!is_array($cart)) {
            $cart = [];
        }

        $found = false;
        foreach ($cart as &$cartItem) {
            if ((int) ($cartItem['product_id'] ?? 0) === (int) $row['product_id']
                && (int) ($cartItem['product_size_id'] ?? 0) === (int) $row['product_size_id']
                && strtoupper((string) ($cartItem['currency'] ?? 'USD')) === $currency
            ) {
                $cartItem['quantity'] = min((int) $cartItem['quantity'] + $quantity, $stock);
                $found = true;
                break;
            }
        }
        unset($cartItem);

        if (!$found) {
            $cart[] = [
                'product_id' => (int) $row['product_id'],
                'product_size_id' => (int) $row['product_size_id'],
                'slug' => $row['slug'],
                'quantity' => $quantity,
                'currency' => $currency,
            ];
        }
        session()->put('guest_cart', $cart);
    }
}
