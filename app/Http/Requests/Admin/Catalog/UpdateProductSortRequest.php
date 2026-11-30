<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\UpdateProductSortPayload;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/** Body JSON dari admin_products: {"order": ["12", "7", …]} (urutan id produk baru). */
final class UpdateProductSortRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'order' => ['present', 'array'],
        ];
    }

    public function payload(): UpdateProductSortPayload
    {
        /** @var array<int|string, mixed> $order */
        $order = (array) $this->input('order', []);

        return new UpdateProductSortPayload(
            productIds: array_map(static fn (mixed $id): int => (int) $id, array_values($order)),
        );
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['success' => false, 'message' => 'Invalid data.'], 400),
        );
    }
}
