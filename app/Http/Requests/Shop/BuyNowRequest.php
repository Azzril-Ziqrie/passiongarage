<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\BuyNowPayload;

final class BuyNowRequest extends ShopFormRequest
{
    public function payload(): BuyNowPayload
    {
        return new BuyNowPayload(
            productId: $this->postedInt('product_id'),
            productSizeId: $this->postedInt('product_size_id'),
            quantity: max(1, $this->postedInt('quantity', 1)),
        );
    }

    /** Sama dengan cek HTTP_X_REQUESTED_WITH === 'xmlhttprequest' versi lama. */
    public function isAjaxCall(): bool
    {
        return strtolower((string) $this->header('X-Requested-With', '')) === 'xmlhttprequest';
    }
}
