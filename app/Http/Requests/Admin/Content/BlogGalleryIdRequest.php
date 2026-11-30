<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\ContentItemIdPayload;
use Illuminate\Foundation\Http\FormRequest;

/** Hapus satu gambar galeri artikel (field gallery_id, sama dengan form lama). */
final class BlogGalleryIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['gallery_id' => ['nullable']];
    }

    public function payload(): ContentItemIdPayload
    {
        return new ContentItemIdPayload((int) $this->input('gallery_id', 0));
    }
}