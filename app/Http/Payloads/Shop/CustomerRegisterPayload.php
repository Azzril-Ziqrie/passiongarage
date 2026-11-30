<?php

declare(strict_types=1);

namespace App\Http\Payloads\Shop;

/** Pendaftaran pelanggan (halaman register & auth_api). Nama & email sudah di-trim. */
final readonly class CustomerRegisterPayload
{
    public function __construct(
        public string $fullName,
        public string $email,
        public string $password,
        public string $confirmPassword,
    ) {}
}
