<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\ContentItemIdPayload;
use Illuminate\Foundation\Http\FormRequest;

/** Hapus / toggle slide hero (field slide_id, sama dengan form lama). */
final class HeroSlideIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['slide_id' => ['nullable']];
    }

    public function payload(): ContentItemIdPayload
    {
        return new ContentItemIdPayload((int) $this->input('slide_id', 0));
    }
}