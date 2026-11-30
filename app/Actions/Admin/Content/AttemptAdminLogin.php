<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Services\AdminAuth;

/**
 * Login admin dengan password tunggal + batas percobaan per IP.
 * Return null kalau berhasil (sesi sudah login), atau pesan error. (dulu blok POST di admin/login.php)
 */
final readonly class AttemptAdminLogin
{
    private const FAILURE_DELAY_MICROSECONDS = 500000; // perlambat tebak-tebakan

    public function __construct(
        private AdminAuth $auth,
    ) {}

    public function handle(string $password): ?string
    {
        $locked = $this->auth->lockedSeconds();
        if ($locked > 0) {
            return $this->lockedMessage($locked);
        }

        // verifyPassword() menolak hash kosong dan placeholder "__HASH__", sama dengan versi lama
        if ($this->auth->verifyPassword($password)) {
            $this->auth->clearFailures();
            $this->auth->loginOk();
            return null;
        }

        $this->auth->registerFailure();
        usleep(self::FAILURE_DELAY_MICROSECONDS);
        $locked = $this->auth->lockedSeconds();

        return $locked > 0 ? $this->lockedMessage($locked) : 'Incorrect password.';
    }

    private function lockedMessage(int $seconds): string
    {
        return 'Too many attempts. Try again in ' . (int) ceil($seconds / 60) . ' minute(s).';
    }
}
