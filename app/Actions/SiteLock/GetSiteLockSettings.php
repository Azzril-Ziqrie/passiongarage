<?php

declare(strict_types=1);

namespace App\Actions\SiteLock;

use App\Services\SettingsService;
use App\Support\SiteLockRules;

/**
 * Selalu array lengkap: ['enabled' => bool, 'hash' => string, 'message' => string].
 * hash kosong = password default. Belum pernah disimpan → terkunci dengan password default.
 * (dulu siteLockSettings())
 */
final readonly class GetSiteLockSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    /** @return array{enabled: bool, hash: string, message: string} */
    public function handle(): array
    {
        $settings = ['enabled' => true, 'hash' => '', 'message' => SiteLockRules::DEFAULT_MESSAGE];
        $saved = $this->settings->adminJson(SiteLockRules::KEY);
        if (is_array($saved)) {
            $settings['enabled'] = ! empty($saved['enabled']);
            $settings['hash'] = (string) ($saved['hash'] ?? '');
            $settings['message'] = (string) ($saved['message'] ?? SiteLockRules::DEFAULT_MESSAGE);
        }

        return $settings;
    }
}
