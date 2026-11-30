<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

/** Mode checkout: keranjang biasa, atau "Buy now" untuk satu produk (session buy_now). */
enum CheckoutMode: string
{
    case Cart = 'cart';
    case BuyNow = 'buy_now';

    /** Nilai apa pun selain "buy_now" dianggap keranjang, sama seperti versi lama. */
    public static function fromInput(?string $value): self
    {
        return strtolower(trim((string) $value)) === self::BuyNow->value ? self::BuyNow : self::Cart;
    }
}
