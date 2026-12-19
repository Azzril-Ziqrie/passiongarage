<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\HeroSlidePayload;
use App\Http\Requests\Admin\Content\Concerns\ReadsUploadedFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Tambah slide (POST /admin/dashboard-hero) dan ubah slide (POST /admin/dashboard-hero/update). */
final class SaveHeroSlideRequest extends FormRequest
{
    use ReadsUploadedFiles;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title'       => ['nullable', 'string'],
            'subtitle'    => ['nullable', 'string'],
            'button_text' => ['nullable', 'string'],
            'button_link' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->routeIs('admin.content.hero.update')) {
                    if ((int) $this->input('slide_id', 0) <= 0) {
                        $validator->errors()->add('slide_id', 'Invalid slide id.');
                    }
                    return;
                }
                if ($this->singleFile('image') === null) {
                    $validator->errors()->add('image', 'Please choose an image or video file.');
                }
            },
        ];
    }

    public function payload(): HeroSlidePayload
    {
        return new HeroSlidePayload(
            slideId: (int) $this->input('slide_id', 0),
            title: $this->optionalText('title'),
            subtitle: $this->optionalText('subtitle'),
            buttonText: $this->optionalText('button_text'),
            buttonLink: $this->optionalText('button_link'),
            sortOrder: (int) $this->input('sort_order', 0),
            isActive: $this->has('is_active'),
            image: $this->singleFile('image'),
        );
    }
}
