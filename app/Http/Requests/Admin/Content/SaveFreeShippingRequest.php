<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\FreeShippingPayload;
use App\Support\FreeShippingRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveFreeShippingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scope'        => ['nullable', 'string'],
            'min_subtotal' => ['nullable'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (!isset(FreeShippingRules::SCOPES[$this->scope()])) {
                    $validator->errors()->add('scope', 'Choose where free shipping applies.');
                    return;
                }
                $minRaw = $this->minRaw();
                if ($minRaw !== '' && (!is_numeric($minRaw) || (float) $minRaw < 0)) {
                    $validator->errors()->add('min_subtotal', 'Minimum order must be a number of 0 or more.');
                }
            },
        ];
    }

    public function payload(): FreeShippingPayload
    {
        $minRaw = $this->minRaw();

        return new FreeShippingPayload(
            enabled: !empty($this->input('enabled')),
            scope: $this->scope(),
            minSubtotal: $minRaw === '' ? 0.0 : (float) $minRaw,
        );
    }

    private function scope(): string
    {
        return (string) $this->input('scope', FreeShippingRules::SCOPE_ALL);
    }

    private function minRaw(): string
    {
        return str_replace(',', '.', trim((string) $this->input('min_subtotal', '')));
    }
}
