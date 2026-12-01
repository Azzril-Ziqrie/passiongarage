<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Services\AdminAuth;

/**
 * Login admin dengan password tunggal. Tidak ada kunci "Too many attempts" (dimatikan atas permintaan pemilik),
 * hanya jeda singkat setelah password salah untuk memperlambat tebak-tebakan.
 * Return null kalau berhasil (sesi sudah login), atau pesan error. (dulu blok POST di admin/login.php)
 */
final readonly class AttemptAdminLogin
{
    private const FAILURE_DELAY_MICROSECONDS = 500000;

    public function __construct(
        private AdminAuth $auth,
    ) {}

    public function handle(string $password): ?string
    {
        if ($this->auth->verifyPassword($password)) {
            $this->auth->loginOk();

            return null;
        }

        usleep(self::FAILURE_DELAY_MICROSECONDS);

        return 'Incorrect password.';
    }
}
