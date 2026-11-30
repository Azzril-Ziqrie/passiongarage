<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

use Illuminate\Http\UploadedFile;

/** Form item homepage media (tambah & ubah), sudah dirapikan seperti homeMediaFields() lama. */
final readonly class HomeMediaPayload
{
    public function __construct(
        public int $itemId,
        public string $placement,
        public ?string $title,
        public ?string $subtitle,
        public ?string $link,
        public int $sortOrder,
        public bool $isActive,
        public ?UploadedFile $media,
    ) {}

    /** @return array<string, mixed> kolom home_media tanpa media/width/height */
    public function toArray(): array
    {
        return [
            'placement'  => $this->placement,
            'title'      => $this->title,
            'subtitle'   => $this->subtitle,
            'link'       => $this->link,
            'sort_order' => $this->sortOrder,
            'is_active'  => $this->isActive ? 1 : 0,
        ];
    }
}
