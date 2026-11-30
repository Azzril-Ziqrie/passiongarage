<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

use App\Actions\Checkout\CheckoutMode;

/** AJAX ubah jumlah / hapus barang di checkout (ajax_update_qty / ajax_remove_item). */
final readonly class CheckoutItemPayload
{
    public function __construct(
        public CheckoutMode $mode,
        public int $productSizeId,
        public int $quantity,
    ) {}

    /** @return array{mode: string, product_size_id: int, qty: int} */
    public function toArray(): array
    {
        return ['mode' => $this->mode->value, 'product_size_id' => $this->productSizeId, 'qty' => $this->quantity];
    }
}
