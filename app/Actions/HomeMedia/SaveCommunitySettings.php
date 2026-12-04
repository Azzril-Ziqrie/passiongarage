<?php

declare(strict_types=1);

namespace App\Actions\HomeMedia;

use App\Services\SettingsService;
use App\Support\CommunityRules;

/** Simpan judul & posisi section Community ke admin_settings. */
final readonly class SaveCommunitySettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    public function handle(string $title, int $productsBefore): void
    {
        $this->settings->saveAdminValue(CommunityRules::KEY, (string) json_encode([
            'title' => mb_substr(trim($title), 0, CommunityRules::TITLE_MAX),
            'products_before' => max(0, min(CommunityRules::PRODUCTS_BEFORE_MAX, $productsBefore)),
        ]));
    }
}
