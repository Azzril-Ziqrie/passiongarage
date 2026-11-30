<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\ContentItemIdPayload;
use Illuminate\Foundation\Http\FormRequest;

/** Hapus / toggle item homepage media (field item_id, sama dengan form lama). */
final class HomeMediaItemIdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['item_id' => ['nullable']];
    }

    public function payload(): ContentItemIdPayload
    {
        return new ContentItemIdPayload((int) $this->input('item_id', 0));
    }
}