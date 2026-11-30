<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\ChangePasswordPayload;
use App\Services\AdminAuth;

/**
 * Ganti password admin dari dashboard. Pengecekan berurutan & pesan sama dengan versi lama.
 * Sesi ini tetap login (ID sesi baru); sesi lain otomatis keluar karena versi password berubah.
 * (dulu blok "ganti password admin" di admin/dashboard.php)
 */
final readonly class ChangeAdminPassword
{
    private const MIN_LENGTH = 10;
    private const MAX_LENGTH = 72; // batas bcrypt
    private const FAILURE_DELAY_MICROSECONDS = 500000;

    public function __construct(
        private AdminAuth $auth,
    ) {}

    public function handle(ChangePasswordPayload $payload): ContentActionResult
    {
        $locked = $this->auth->lockedSeconds();
        if ($locked > 0) {
            return ContentActionResult::failure('Too many failed attempts. Try again in ' . (int) ceil($locked / 60) . ' minute(s).');
        }
        if (!password_verify($payload->currentPassword, $this->auth->currentHash())) {
            $this->auth->registerFailure();
            usleep(self::FAILURE_DELAY_MICROSECONDS);
            return ContentActionResult::failure('Current password is incorrect.');
        }

        $error = match (true) {
            strlen($payload->newPassword) < self::MIN_LENGTH => 'New password must be at least 10 characters.',
            strlen($payload->newPassword) > self::MAX_LENGTH => 'New password must be 72 characters or fewer.',
            $payload->newPassword === $payload->currentPassword => 'New password must be different from the current one.',
            $payload->newPassword !== $payload->confirmPassword => 'New password and confirmation do not match.',
            default => $this->auth->setPassword($payload->newPassword),
        };
        if ($error !== null) {
            return ContentActionResult::failure($error);
        }

        $this->auth->clearFailures();
        session()->regenerate(true);
        session(['admin_pw_ver' => $this->auth->pwVersion()]);

        return ContentActionResult::success('Password changed. Other signed-in sessions have been signed out.');
    }
}
