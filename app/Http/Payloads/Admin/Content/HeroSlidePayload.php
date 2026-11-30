<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

use Illuminate\Http\UploadedFile;

/** Form slide hero (tambah & ubah). Teks kosong disimpan sebagai NULL. */
final readonly class HeroSlidePayload
{
    public function __construct(
        public int $slideId,
        public ?string $title,
        public ?string $subtitle,
        public ?string $buttonText,
        public ?string $buttonLink,
        public int $sortOrder,
        public bool $isActive,
        public ?UploadedFile $image,
    ) {}

    /** @return array<string, mixed> kolom hero_slides tanpa image */
    public function toArray(): array
    {
        return [
            'title'       => $this->title,
            'subtitle'    => $this->subtitle,
            'button_text' => $this->buttonText,
            'button_link' => $this->buttonLink,
            'sort_order'  => $this->sortOrder,
            'is_active'   => $this->isActive ? 1 : 0,
        ];
    }
}
