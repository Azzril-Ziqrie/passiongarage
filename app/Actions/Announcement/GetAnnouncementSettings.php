<?php

declare(strict_types=1);

namespace App\Actions\Announcement;

use App\Services\SettingsService;
use App\Support\AnnouncementRules;

/** Pengaturan tersimpan, digabung dengan default; selalu array lengkap. (dulu announcementSettings()) */
final readonly class GetAnnouncementSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    public function handle(string $key = AnnouncementRules::KEY): array
    {
        $saved = $this->settings->adminJson($key);

        return is_array($saved) ? AnnouncementRules::normalize($saved) : AnnouncementRules::DEFAULTS;
    }
}
