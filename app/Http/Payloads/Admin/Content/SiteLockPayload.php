<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class SiteLockPayload
{
    public function __construct(
        public bool $enabled,
        public string $message,
        /** null = password lama tetap dipakai */
        public ?string $newPassword,
    ) {}
}
