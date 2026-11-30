<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pengaturan site lock (password gate storefront). (dulu includes/site_lock.php)
 * Diatur dari admin (/admin/dashboard-site-lock), disimpan sebagai satu baris JSON di admin_settings
 * (key "site_lock"). Gate-nya: App\Http\Middleware\SiteGate.
 *
 * Password disimpan sebagai hash; huruf besar/kecil dan spasi diabaikan saat dicocokkan
 * ("Passion Garage" = "passiongarage").
 *
 * Baca/simpan: App\Actions\SiteLock\{GetSiteLockSettings, SaveSiteLockSettings}.
 */
final readonly class SiteLockRules
{
    public const KEY = 'site_lock';

    public const DEFAULT_PASSWORD = 'passiongarage';

    public const MIN_LENGTH = 4;

    public const DEFAULT_MESSAGE = 'Website under maintenance';

    public const MESSAGE_MAX = 120;

    /** Nilai stamp sesi saat masih memakai password default. */
    private const DEFAULT_STAMP = 'default';

    public static function normalizePassword(string $password): string
    {
        return mb_strtolower((string) preg_replace('/\s+/u', '', $password));
    }

    public static function verify(array $settings, string $input): bool
    {
        $input = self::normalizePassword($input);

        return $settings['hash'] === ''
            ? hash_equals(self::normalizePassword(self::DEFAULT_PASSWORD), $input)
            : password_verify($input, $settings['hash']);
    }

    /** Penanda sesi: ganti password → semua pengunjung yang sudah masuk harus memasukkan password baru. */
    public static function stamp(array $settings): string
    {
        return $settings['hash'] === '' ? self::DEFAULT_STAMP : substr(hash('sha256', $settings['hash']), 0, 16);
    }
}
