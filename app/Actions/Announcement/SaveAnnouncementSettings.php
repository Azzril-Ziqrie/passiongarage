<?php

declare(strict_types=1);

namespace App\Actions\Announcement;

use App\Services\SettingsService;
use App\Support\AnnouncementRules;

/**
 * Simpan pengaturan announcement. $settings sebaiknya sudah lewat AnnouncementRules::normalize().
 * (dulu announcementSave())
 */
final readonly class SaveAnnouncementSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    public function handle(array $settings, string $key = AnnouncementRules::KEY): void
    {
        $this->settings->saveAdminValue($key, (string) json_encode($settings, JSON_UNESCAPED_UNICODE));
    }
}
