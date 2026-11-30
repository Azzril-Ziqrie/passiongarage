<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class SaveDiscountPayload
{
    public function __construct(
        public int $productId,
        /** null = tanpa diskon (isian kosong) */
        public ?float $discountPercent,
        /** "Y-m-d H:i:s" atau null */
        public ?string $discountStartAt,
        /** "Y-m-d H:i:s" atau null */
        public ?string $discountEndAt,
        public bool $isDiscountActive,
    ) {}

    /** @return array{discount_percent: ?float, discount_start_at: ?string, discount_end_at: ?string, is_discount_active: int} */
    public function toArray(): array
    {
        return [
            'discount_percent' => $this->discountPercent,
            'discount_start_at' => $this->discountStartAt,
            'discount_end_at' => $this->discountEndAt,
            'is_discount_active' => $this->isDiscountActive ? 1 : 0,
        ];
    }
}
