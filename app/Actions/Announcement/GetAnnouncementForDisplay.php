<?php

declare(strict_types=1);

namespace App\Actions\Announcement;

use App\Support\AnnouncementRules;

/** Pengaturan yang siap tampil, atau null bila bar mati / tidak ada pesan. (dulu announcementForDisplay()) */
final readonly class GetAnnouncementForDisplay
{
    public function __construct(
        private GetAnnouncementSettings $getSettings,
    ) {}

    public function handle(string $key = AnnouncementRules::KEY): ?array
    {
        $settings = $this->getSettings->handle($key);

        return $settings['enabled'] && $settings['messages'] ? $settings : null;
    }
}
