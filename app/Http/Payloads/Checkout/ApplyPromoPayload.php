<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

use App\Actions\Checkout\CheckoutMode;

/** AJAX pratinjau kode promo (ajax_apply_promo). shippingUsd = ongkir yang sedang dipilih di browser. */
final readonly class ApplyPromoPayload
{
    public function __construct(
        public CheckoutMode $mode,
        public string $promoCode,
        public float $shippingUsd,
    ) {}

    /** @return array{mode: string, promo_code: string, shipping_usd: float} */
    public function toArray(): array
    {
        return ['mode' => $this->mode->value, 'promo_code' => $this->promoCode, 'shipping_usd' => $this->shippingUsd];
    }
}
