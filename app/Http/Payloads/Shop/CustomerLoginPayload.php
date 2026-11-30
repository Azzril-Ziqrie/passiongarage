<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Login pelanggan lewat auth_api (email sudah di-trim, password apa adanya). */
final readonly class CustomerLoginPayload
{
    public function __construct(
        public string $email,
        public string $password,
    ) {}
}
