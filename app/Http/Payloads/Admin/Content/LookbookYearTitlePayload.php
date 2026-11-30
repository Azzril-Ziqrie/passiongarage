<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class LookbookYearTitlePayload
{
    public function __construct(
        public int $year,
        public string $yearTitle,
    ) {}
}
