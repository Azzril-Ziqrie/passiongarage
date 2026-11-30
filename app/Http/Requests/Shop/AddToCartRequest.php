<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\AddToCartPayload;

final class AddToCartRequest extends ShopFormRequest
{
    public function payload(): AddToCartPayload
    {
        return new AddToCartPayload(
            productId: $this->postedInt('product_id'),
            productSizeId: $this->postedInt('product_size_id'),
            quantity: $this->postedInt('quantity', 1),
        );
    }
}
