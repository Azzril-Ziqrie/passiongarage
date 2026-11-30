<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class CampaignBatchPayload
{
    public function __construct(
        public string $subject,
        public string $message,
        public int $offset,
    ) {}
}
