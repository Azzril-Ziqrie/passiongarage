<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\LookbookUploadPayload;
use App\Http\Requests\Admin\Content\Concerns\ReadsUploadedFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UploadLookbookPhotosRequest extends FormRequest
{
    use ReadsUploadedFiles;

    public const YEAR_MIN = 2000;
    public const YEAR_MAX = 2100;
    public const YEAR_ERROR = 'Please enter a valid year between 2000 and 2100.';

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
                if ($year < self::YEAR_MIN || $year > self::YEAR_MAX) {
                    $validator->errors()->add('year', self::YEAR_ERROR);
                    return;
                }
                if ($this->multipleFiles('photos') === []) {
                    $validator->errors()->add('photos', 'Please select at least one photo to upload.');
                }
            },
        ];
    }

    public function payload(): LookbookUploadPayload
    {
        return new LookbookUploadPayload(
            year: (int) $this->input('year', 0),
            yearTitle: trim((string) $this->input('year_title', '')),
            photos: $this->multipleFiles('photos'),
        );
    }
}
