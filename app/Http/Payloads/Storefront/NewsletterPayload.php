<?php

declare(strict_types=1);

namespace App\Http\Payloads\Storefront;

final readonly class NewsletterPayload
{
    public function __construct(
        public string $email,
        public bool $isBot,
    ) {}

    /** @return array{email: string} */
    public function toArray(): array
    {
        return ['email' => $this->email];
    }
}
