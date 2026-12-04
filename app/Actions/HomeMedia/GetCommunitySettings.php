<?php

declare(strict_types=1);

namespace App\Actions\HomeMedia;

use App\Services\SettingsService;
use App\Support\CommunityRules;

/** Selalu array lengkap: ['title' => string (boleh kosong), 'products_before' => int]. */
final readonly class GetCommunitySettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    /** @return array{title: string, products_before: int} */
    public function handle(): array
    {
        $saved = $this->settings->adminJson(CommunityRules::KEY) ?? [];

        return [
            'title' => (string) ($saved['title'] ?? CommunityRules::DEFAULT_TITLE),
            'products_before' => (int) ($saved['products_before'] ?? CommunityRules::DEFAULT_PRODUCTS_BEFORE),
        ];
    }
}
