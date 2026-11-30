<?php

declare(strict_types=1);

namespace App\Actions\FreeShipping;

use App\Services\SettingsService;
use App\Support\FreeShippingRules;
use InvalidArgumentException;

/** Simpan pengaturan gratis ongkir ke admin_settings. (dulu freeShippingSave()) */
final readonly class SaveFreeShippingSettings
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    public function handle(bool $enabled, string $scope, float $minSubtotal): void
    {
        if (! isset(FreeShippingRules::SCOPES[$scope])) {
            throw new InvalidArgumentException('Unknown free shipping scope.');
        }
        $this->settings->saveAdminValue(FreeShippingRules::KEY, (string) json_encode([
            'enabled' => $enabled,
            'scope' => $scope,
            'min_subtotal' => max(0.0, round($minSubtotal, 2)),
        ]));
    }
}
