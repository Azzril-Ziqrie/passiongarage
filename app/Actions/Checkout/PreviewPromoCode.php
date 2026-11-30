<?php

declare(strict_types=1);

namespace App\Actions\Checkout;

use App\Actions\Promo\ResolvePromoCode;
use App\Http\Payloads\Checkout\ApplyPromoPayload;
use App\Support\PromoRules;

/**
 * AJAX "Apply" kode promo di checkout: pratinjau saja, potongan dihitung ulang saat order dibuat.
 * JSON sama dengan versi lama: {success, code, type, label, item_discount, message} atau {success:false, message}.
 */
final readonly class PreviewPromoCode
{
    public function __construct(
        private ResolvePromoCode $resolvePromoCode,
    ) {}

    /** @return array<string, mixed> */
    public function handle(ApplyPromoPayload $payload, float $subtotal): array
    {
        $applied = $this->resolvePromoCode->handle($payload->promoCode, $subtotal, $payload->shippingUsd);

        if ($applied['promo'] === null) {
            return ['success' => false, 'message' => $applied['error'] ?? 'Please enter a promo code.'];
        }

        $promo = $applied['promo'];
        $label = PromoRules::label($promo);

        return [
            'success' => true,
            'code' => $promo['code'],
            'type' => $promo['type'],
            'label' => $label,
            'item_discount' => number_format($applied['discounts']['item'], 2, '.', ''),
            'message' => $promo['code'] . ' applied: ' . $label . '.',
        ];
    }
}
