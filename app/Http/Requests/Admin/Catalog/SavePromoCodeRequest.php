<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SavePromoCodePayload;
use App\Support\PromoRules;

/** POST /admin/promo-codes — buat kode promo baru, atau perbarui bila id > 0 (dulu action=save, readPromoForm()). */
final class SavePromoCodeRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id' => ['nullable'],
            'code' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'value' => ['nullable'],
            'max_discount' => ['nullable'],
            'min_subtotal' => ['nullable'],
            'starts_at' => ['nullable', 'string'],
            'ends_at' => ['nullable', 'string'],
            'usage_limit' => ['nullable'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => !PromoRules::isValidCodeFormat($this->code())
                ? 'Code must be 3–32 characters: letters, numbers, "-" or "_".'
                : null,
            fn (): ?string => !isset(PromoRules::TYPES[$this->type()]) ? 'Please choose a promo type.' : null,
            fn (): ?string => $this->type() === PromoRules::TYPE_PERCENT && ($this->value() <= 0 || $this->value() > 100)
                ? 'Percent must be between 0 and 100.'
                : null,
            fn (): ?string => $this->type() === PromoRules::TYPE_FIXED && $this->value() <= 0
                ? 'Fixed amount must be greater than 0.'
                : null,
            function (): ?string {
                $startsAt = $this->dateTime('starts_at');
                $endsAt = $this->dateTime('ends_at');
                if ($startsAt === null || $endsAt === null) {
                    return null;
                }

                return strtotime($endsAt) < strtotime($startsAt) ? 'End date must be after the start date.' : null;
            },
        ];
    }

    public function payload(): SavePromoCodePayload
    {
        $type = $this->type();

        $maxDiscount = $this->text('max_discount') !== '' ? (float) $this->input('max_discount') : null;
        if ($type !== PromoRules::TYPE_PERCENT || ($maxDiscount !== null && $maxDiscount <= 0)) {
            $maxDiscount = null;
        }

        return new SavePromoCodePayload(
            id: (int) $this->input('id', 0),
            code: $this->code(),
            description: $this->text('description'),
            type: $type,
            value: $type === PromoRules::TYPE_FREE_SHIPPING ? 0.0 : $this->value(),
            maxDiscount: $maxDiscount,
            minSubtotal: max(0.0, (float) $this->input('min_subtotal', 0)),
            startsAt: $this->dateTime('starts_at'),
            endsAt: $this->dateTime('ends_at'),
            usageLimit: $this->text('usage_limit') !== '' ? max(0, (int) $this->input('usage_limit')) : null,
            isActive: $this->has('is_active'),
        );
    }

    private function code(): string
    {
        return PromoRules::normalizeCode((string) $this->input('code', ''));
    }

    private function type(): string
    {
        return (string) $this->input('type', '');
    }

    private function value(): float
    {
        return (float) $this->input('value', 0);
    }

    private function text(string $key): string
    {
        return trim((string) $this->input($key, ''));
    }

    /** Isian datetime-local → "Y-m-d H:i:s" (null bila kosong). */
    private function dateTime(string $key): ?string
    {
        $value = $this->text($key);

        return $value !== '' ? date('Y-m-d H:i:s', (int) strtotime($value)) : null;
    }
}
