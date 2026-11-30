<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

/** ID satu baris konten admin (slide hero, item home media, artikel, foto lookbook, gambar galeri). */
final readonly class ContentItemIdPayload
{
    public function __construct(
        public int $id,
    ) {}
}
