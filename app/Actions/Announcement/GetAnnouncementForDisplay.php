<?php

declare(strict_types=1);

namespace App\Actions\Announcement;

/** Pengaturan yang siap tampil, atau null bila bar mati / tidak ada pesan. (dulu announcementForDisplay()) */
final readonly class GetAnnouncementForDisplay
{
    public function __construct(
        private GetAnnouncementSettings $getSettings,
    ) {}

    public function handle(): ?array
    {
        $settings = $this->getSettings->handle();

        return $settings['enabled'] && $settings['messages'] ? $settings : null;
    }
}
