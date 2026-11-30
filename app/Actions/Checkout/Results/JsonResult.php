<?php

declare(strict_types=1);

namespace App\Actions\Checkout\Results;

use Illuminate\Http\JsonResponse;

/** Status HTTP + body JSON hasil sebuah Action endpoint (PayPal, ongkir, webhook). */
final readonly class JsonResult
{
    /** @param array<string, mixed> $body */
    public function __construct(
        public int $status,
        public array $body,
        public bool $pretty = false,
    ) {}

    /** @param array<string, mixed> $body */
    public static function make(int $status, array $body): self
    {
        return new self($status, $body);
    }

    /** JSON_PRETTY_PRINT seperti endpoint /config/*.php lama. @param array<string, mixed> $body */
    public static function pretty(int $status, array $body): self
    {
        return new self($status, $body, true);
    }

    public function toResponse(): JsonResponse
    {
        $flags = $this->pretty ? JSON_PRETTY_PRINT : 0;
        return response()
            ->json($this->body, $this->status, ['Content-Type' => 'application/json; charset=utf-8'], $flags);
    }
}
