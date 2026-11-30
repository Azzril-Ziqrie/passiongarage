<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SaveDiscountPayload;

/**
 * POST /admin/set-diskon — simpan diskon & jadwalnya untuk satu produk.
 * Catatan: dropdown produk di halaman ini juga men-submit form yang sama (onchange), persis seperti versi lama.
 */
final class SaveDiscountRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable'],
            'discount_percent' => ['nullable'],
            'discount_start_at' => ['nullable', 'string'],
            'discount_end_at' => ['nullable', 'string'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => $this->productId() <= 0 ? 'Please select a product.' : null,
            fn (): ?string => $this->text('discount_percent') !== '' && !is_numeric($this->text('discount_percent'))
                ? 'Discount percent must be a number.'
                : null,
            function (): ?string {
                $percent = $this->text('discount_percent');
                if ($percent === '') {
                    return null;
                }
                $value = (float) $percent;

                return $value < 0 || $value > 100 ? 'Discount percent must be between 0 and 100.' : null;
            },
            function (): ?string {
                $start = $this->text('discount_start_at');
                $end = $this->text('discount_end_at');
                if ($start === '' || $end === '') {
                    return null;
                }

                return strtotime($end) < strtotime($start) ? 'Discount end date must be after start date.' : null;
            },
        ];
    }

    protected function keepsInput(): bool
    {
        return false;
    }

    protected function failureRedirectUrl(): string
    {
        $productId = $this->productId();

        return url('admin/set-diskon') . ($productId > 0 ? '?product_id=' . $productId : '');
    }

    public function payload(): SaveDiscountPayload
    {
        $percent = $this->text('discount_percent');

        return new SaveDiscountPayload(
            productId: $this->productId(),
            discountPercent: $percent !== '' ? (float) $percent : null,
            discountStartAt: $this->dateTime('discount_start_at'),
            discountEndAt: $this->dateTime('discount_end_at'),
            isDiscountActive: $this->has('is_discount_active'),
        );
    }

    private function productId(): int
    {
        return (int) $this->input('product_id', 0);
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
