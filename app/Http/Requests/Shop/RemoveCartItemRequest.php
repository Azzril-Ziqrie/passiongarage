<?php

declare(strict_types=1);

namespace App\Http\Requests\Shop;

use App\Http\Payloads\Shop\RemoveCartItemPayload;

final class RemoveCartItemRequest extends ShopFormRequest
{
    public function payload(): RemoveCartItemPayload
    {
        return new RemoveCartItemPayload(
            action: $this->postedString('action'),
            cartItemId: $this->postedInt('cart_item_id'),
        );
    }
}
