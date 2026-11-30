<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Form "Remove" di halaman cart (action=remove_item, cart_item_id). */
final readonly class RemoveCartItemPayload
{
    public const ACTION_REMOVE_ITEM = 'remove_item';

    public function __construct(
        public string $action,
        public int $cartItemId,
    ) {}

    public function isRemoveItem(): bool
    {
        return $this->action === self::ACTION_REMOVE_ITEM;
    }
}
