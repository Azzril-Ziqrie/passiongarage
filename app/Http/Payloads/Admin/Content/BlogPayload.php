<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

use Illuminate\Http\UploadedFile;

/** Form artikel research/blog (tambah & ubah). */
final readonly class BlogPayload
{
    /**
     * @param UploadedFile[] $gallery
     */
    public function __construct(
        public int $id,
        public string $title,
        public ?string $subtitle,
        public ?string $author,
        public string $content,
        public ?string $extraText,
        public ?UploadedFile $mainImage,
        public array $gallery,
    ) {}

    /** @return array<string, mixed> kolom blogs tanpa main_image */
    public function toArray(): array
    {
        return [
            'title'      => $this->title,
            'subtitle'   => $this->subtitle,
            'author'     => $this->author,
            'content'    => $this->content,
            'extra_text' => $this->extraText,
        ];
    }
}
