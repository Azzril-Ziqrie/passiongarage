<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Support\CommunityRules;
use Illuminate\Foundation\Http\FormRequest;

final class SaveCommunitySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'community_title' => ['nullable', 'string', 'max:'.CommunityRules::TITLE_MAX],
            'products_before' => ['required', 'integer', 'min:0', 'max:'.CommunityRules::PRODUCTS_BEFORE_MAX],
        ];
    }
}
