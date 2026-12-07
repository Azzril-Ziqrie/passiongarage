<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Support\LinkPageRules;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SaveLinkPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $safeUrl = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! LinkPageRules::isSafeUrl((string) $value)) {
                $fail('Links must start with https://, mailto:, tel:, or / for a page on this site.');
            }
        };

        return [
            'title' => ['required', 'string', 'max:60'],
            'bio' => ['nullable', 'string', 'max:160'],
            'background' => ['required', Rule::in(LinkPageRules::BACKGROUNDS)],
            'preset' => ['required', Rule::in(array_keys(LinkPageRules::PRESETS))],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'image' => ['nullable', 'file', 'max:10240'],
            'links' => ['nullable', 'array', 'max:'.LinkPageRules::MAX_LINKS],
            'links.*.label' => ['required', 'string', 'max:60'],
            'links.*.url' => ['required', 'string', 'max:500', $safeUrl],
        ];
    }

    /** @return array<string, mixed> */
    public function messages(): array
    {
        return [
            'links.*.label.required' => 'Every link needs a title.',
            'links.*.url.required' => 'Every link needs an address.',
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $links = [];
        foreach ((array) $this->input('links', []) as $link) {
            $links[] = ['label' => (string) $link['label'], 'url' => (string) $link['url'], 'active' => ! empty($link['active'])];
        }

        return [
            'enabled' => $this->boolean('enabled'),
            'title' => (string) $this->input('title'),
            'bio' => (string) $this->input('bio'),
            'background' => (string) $this->input('background'),
            'preset' => (string) $this->input('preset'),
            'color' => (string) $this->input('color'),
            'links' => $links,
        ];
    }
}
