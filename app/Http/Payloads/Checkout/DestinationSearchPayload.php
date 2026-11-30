<?php

declare(strict_types=1);

namespace App\Http\Payloads\Checkout;

/** Query pencarian tujuan kirim (?search=&limit=&offset=). limit <= 0 → 10, seperti versi lama. */
final readonly class DestinationSearchPayload
{
    public const DEFAULT_LIMIT = 10;

    public function __construct(
        public string $search,
        public int $limit,
        public int $offset,
    ) {}

    /** @return array{search: string, limit: int, offset: int} */
    public function toArray(): array
    {
        return ['search' => $this->search, 'limit' => $this->limit, 'offset' => $this->offset];
    }
}
