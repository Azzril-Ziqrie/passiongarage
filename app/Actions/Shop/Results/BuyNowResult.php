<?php

declare(strict_types=1);

namespace App\Actions\Shop\Results;

/**
 * Hasil buy-now: untuk request AJAX dikirim sebagai JSON (status + message + extra),
 * untuk request biasa dialihkan ke $redirect.
 */
final readonly class BuyNowResult
{
    /** @param array<string, mixed> $extra */
    public function __construct(
        public bool $success,
        public string $message,
        public int $status,
        public string $redirect,
        public array $extra = [],
    ) {}

    /** @return array<string, mixed> */
    public function jsonBody(): array
    {
        return array_merge(['success' => $this->success, 'message' => $this->message], $this->extra);
    }
}
