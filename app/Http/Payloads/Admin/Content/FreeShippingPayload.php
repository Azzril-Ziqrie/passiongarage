<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Content;

final readonly class FreeShippingPayload
{
    public function __construct(
        public bool $enabled,
        public string $scope,
        public float $minSubtotal,
    ) {}
}
