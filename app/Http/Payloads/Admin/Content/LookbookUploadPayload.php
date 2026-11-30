<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

use Illuminate\Http\UploadedFile;

final readonly class LookbookUploadPayload
{
    /**
     * @param UploadedFile[] $photos
     */
    public function __construct(
        public int $year,
        public string $yearTitle,
        public array $photos,
    ) {}
}
