<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Services\AdminAuth;

/**
 * Buat password admin pertama dari halaman login (hanya saat admin_settings belum punya password_hash).
 * Berhasil → langsung login. Return null kalau berhasil, atau pesan error.
 */
final readonly class CreateAdminPassword
{
    private const MIN_LENGTH = 8;
    private const MAX_LENGTH = 72; // batas bcrypt

    public function __construct(
        private AdminAuth $auth,
    ) {}

    public function handle(string $newPassword, string $confirmPassword): ?string
    {
        $error = match (true) {
            strlen($newPassword) < self::MIN_LENGTH => 'Password must be at least 8 characters.',
            strlen($newPassword) > self::MAX_LENGTH => 'Password must be 72 characters or fewer.',
            $newPassword !== $confirmPassword => 'Password and confirmation do not match.',
            // Password sudah dibuat orang lain di sela waktu: kembali ke form login biasa.
            ! $this->auth->needsSetup(true) => 'An admin password already exists. Please sign in.',
            default => $this->auth->setPassword($newPassword),
        };
        if ($error !== null) {
            return $error;
        }

        $this->auth->loginOk();

        return null;
    }
}
