<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class AdminLoginPayload
{
    public function __construct(
        public string $password,
        public string $newPassword,
        public string $confirmPassword,
        public string $next,
    ) {}
}
