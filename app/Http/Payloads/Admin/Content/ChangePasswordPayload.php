<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class ChangePasswordPayload
{
    public function __construct(
        public string $currentPassword,
        public string $newPassword,
        public string $confirmPassword,
    ) {}
}
