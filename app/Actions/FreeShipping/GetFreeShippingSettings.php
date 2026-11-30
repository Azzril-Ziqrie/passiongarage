<?php

declare(strict_types=1);

namespace App\Actions\FreeShipping;

use App\Services\SettingsService;
use App\Support\FreeShippingRules;

/**
 * Selalu array lengkap: ['enabled' => bool, 'scope' => string, 'min_subtotal' => float (USD, 0 = tanpa minimum)].
 * (dulu freeShippingSettings())
 */
final readonly class GetFreeShippingSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    /** @return array{enabled: bool, scope: string, min_subtotal: float} */
    public function handle(): array
    {
        $settings = ['enabled' => false, 'scope' => FreeShippingRules::SCOPE_ALL, 'min_subtotal' => 0.0];
        $saved = $this->settings->adminJson(FreeShippingRules::KEY);
        if (is_array($saved)) {
            $settings['enabled'] = ! empty($saved['enabled']);
            $settings['scope'] = isset(FreeShippingRules::SCOPES[$saved['scope'] ?? '']) ? (string) $saved['scope'] : FreeShippingRules::SCOPE_ALL;
            $settings['min_subtotal'] = max(0.0, round((float) ($saved['min_subtotal'] ?? 0), 2));
        }

        return $settings;
    }
}
