<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Http\Payloads\Admin\Content\HomeMediaPayload;
use App\Http\Requests\Admin\Content\Concerns\ChecksSafeLink;
use App\Http\Requests\Admin\Content\Concerns\ReadsUploadedFiles;
use App\Support\HomeMediaRenderer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Tambah / ubah item homepage media. Field dirapikan seperti homeMediaFields() lama. */
final class SaveHomeMediaRequest extends FormRequest
{
    use ChecksSafeLink;
    use ReadsUploadedFiles;

    private const TITLE_MAX    = 150;
    private const SUBTITLE_MAX = 255;
    private const LINK_MAX     = 500;
    private const DEFAULT_PLACEMENT = 'top';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'placement' => ['nullable', 'string'],
            'title'     => ['nullable', 'string'],
            'subtitle'  => ['nullable', 'string'],
            'link'      => ['nullable', 'string'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (!$this->isSafeLink((string) $this->limitedText('link', self::LINK_MAX))) {
                    $validator->errors()->add('link', $this->unsafeLinkMessage());
                }
            },
        ];
    }

    public function payload(): HomeMediaPayload
    {
        $placement = (string) $this->input('placement', self::DEFAULT_PLACEMENT);

        return new HomeMediaPayload(
            itemId: (int) $this->input('item_id', 0),
            placement: isset(HomeMediaRenderer::PLACEMENTS[$placement]) ? $placement : self::DEFAULT_PLACEMENT,
            title: $this->limitedText('title', self::TITLE_MAX),
            subtitle: $this->limitedText('subtitle', self::SUBTITLE_MAX),
            link: $this->limitedText('link', self::LINK_MAX),
            sortOrder: (int) $this->input('sort_order', 0),
            isActive: $this->has('is_active'),
            media: $this->singleFile('media'),
        );
    }

    private function limitedText(string $key, int $max): ?string
    {
        $value = $this->optionalText($key);
        return $value === null ? null : mb_substr($value, 0, $max);
    }
}
