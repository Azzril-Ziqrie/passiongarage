<?php

declare(strict_types=1);

namespace App\Actions\Shop\Results;

use App\Models\User;

/**
 * Hasil login/daftar pelanggan. Gagal: $user null, $error berisi pesan lama, $status = kode HTTP
 * yang dipakai auth_api (422 validasi, 401 login salah, 409 email sudah terdaftar).
 */
final readonly class CustomerAuthResult
{
    public function __construct(
        public ?User $user,
        public string $error = '',
        public int $status = 200,
    ) {}

    public static function failed(string $error, int $status): self
    {
        return new self(user: null, error: $error, status: $status);
    }

    public function succeeded(): bool
    {
        return $this->user !== null;
    }
}
