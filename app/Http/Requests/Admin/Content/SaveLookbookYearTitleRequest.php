<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\LookbookYearTitlePayload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class SaveLookbookYearTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'year'       => ['nullable'],
            'year_title' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $year = (int) $this->input('year', 0);
                if ($year < UploadLookbookPhotosRequest::YEAR_MIN || $year > UploadLookbookPhotosRequest::YEAR_MAX) {
                    $validator->errors()->add('year', UploadLookbookPhotosRequest::YEAR_ERROR);
                }
            },
        ];
    }

    public function payload(): LookbookYearTitlePayload
    {
        return new LookbookYearTitlePayload(
            year: (int) $this->input('year', 0),
            yearTitle: trim((string) $this->input('year_title', '')),
        );
    }
}
