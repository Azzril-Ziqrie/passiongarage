<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

final readonly class SavePromoCodePayload
{
    public function __construct(
        /** 0 = kode baru */
        public int $id,
        public string $code,
        public string $description,
        public string $type,
        public float $value,
        public ?float $maxDiscount,
        public float $minSubtotal,
        public ?string $startsAt,
        public ?string $endsAt,
        public ?int $usageLimit,
        public bool $isActive,
    ) {}

    /** @return array<string, mixed> Kolom tabel promo_codes */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'description' => $this->description,
            'type' => $this->type,
            'value' => $this->value,
            'max_discount' => $this->maxDiscount,
            'min_subtotal' => $this->minSubtotal,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'usage_limit' => $this->usageLimit,
            'is_active' => $this->isActive ? 1 : 0,
        ];
    }
}
