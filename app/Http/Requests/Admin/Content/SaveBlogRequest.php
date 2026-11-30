<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\BlogPayload;
use App\Http\Requests\Admin\Content\Concerns\ReadsUploadedFiles;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Tambah / ubah artikel research/blog. */
final class SaveBlogRequest extends FormRequest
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
            'title'      => ['nullable', 'string'],
            'subtitle'   => ['nullable', 'string'],
            'author'     => ['nullable', 'string'],
            'content'    => ['nullable', 'string'],
            'extra_text' => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->optionalText('title') === null || $this->optionalText('content') === null) {
                    $validator->errors()->add('title', 'Title and content are required.');
                }
            },
        ];
    }

    public function payload(): BlogPayload
    {
        return new BlogPayload(
            id: (int) $this->input('id', 0),
            title: (string) $this->optionalText('title'),
            subtitle: $this->optionalText('subtitle'),
            author: $this->optionalText('author'),
            content: (string) $this->optionalText('content'),
            extraText: $this->optionalText('extra_text'),
            mainImage: $this->singleFile('main_image'),
            gallery: $this->multipleFiles('gallery'),
        );
    }
}
