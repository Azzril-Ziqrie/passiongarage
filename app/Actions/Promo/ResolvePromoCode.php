<?php

declare(strict_types=1);

namespace App\Actions\Promo;

use App\Support\PromoRules;

/**
 * Cari + cek + hitung dalam satu langkah (dipakai checkout & AJAX apply). (dulu promoResolve())
 *
 * @phpstan-type Result array{promo: ?array, error: ?string, discounts: array{item: float, shipping: float, total: float}}
 */
final readonly class ResolvePromoCode
{
    private const NO_DISCOUNT = ['item' => 0.0, 'shipping' => 0.0, 'total' => 0.0];

    public function __construct(
        private FindPromoCode $findPromoCode,
    ) {}

    /** @return array{promo: ?array, error: ?string, discounts: array{item: float, shipping: float, total: float}} */
    public function handle(string $code, float $subtotal, float $shippingCost): array
    {
        $code = PromoRules::normalizeCode($code);
        if ($code === '') {
            return ['promo' => null, 'error' => null, 'discounts' => self::NO_DISCOUNT];
        }

        $promo = $this->findPromoCode->handle($code);
        if (! $promo) {
            return ['promo' => null, 'error' => 'Promo code not found.', 'discounts' => self::NO_DISCOUNT];
        }

        $error = PromoRules::check($promo, $subtotal);
        if ($error !== null) {
            return ['promo' => null, 'error' => $error, 'discounts' => self::NO_DISCOUNT];
        }

        return ['promo' => $promo, 'error' => null, 'discounts' => PromoRules::discounts($promo, $subtotal, $shippingCost)];
    }
}
