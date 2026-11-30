<?php

declare(strict_types=1);

namespace App\Actions\Shop\Results;

/** Hasil endpoint JSON lama: status HTTP + isi JSON persis seperti versi PHP native. */
final readonly class JsonResult
{
    /** @param array<string, mixed> $body */
    public function __construct(
        public int $status,
        public array $body,
    ) {}
}
