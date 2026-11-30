<?php

declare(strict_types=1);

namespace App\Actions\SiteLock;

use App\Services\SettingsService;
use App\Support\SiteLockRules;

/**
 * Simpan site lock. $newPassword null = password lama tetap dipakai. $message kosong = tanpa teks di bawah logo.
 * (dulu siteLockSave())
 */
final readonly class SaveSiteLockSettings
{
    public function __construct(
        private SettingsService $settings,
        private GetSiteLockSettings $getSiteLockSettings,
    ) {}

    public function handle(bool $enabled, string $message, ?string $newPassword): void
    {
        $current = $this->getSiteLockSettings->handle();
        $hash = $newPassword !== null
            ? password_hash(SiteLockRules::normalizePassword($newPassword), PASSWORD_DEFAULT)
            : $current['hash'];

        $this->settings->saveAdminValue(SiteLockRules::KEY, (string) json_encode(
            ['enabled' => $enabled, 'hash' => $hash, 'message' => mb_substr(trim($message), 0, SiteLockRules::MESSAGE_MAX)],
            JSON_UNESCAPED_UNICODE
        ));
    }
}
