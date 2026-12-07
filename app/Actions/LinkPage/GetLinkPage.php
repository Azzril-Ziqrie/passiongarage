<?php

declare(strict_types=1);

namespace App\Actions\LinkPage;

use App\Services\SettingsService;
use App\Support\Brand;
use App\Support\LinkPageRules;

/** Selalu array lengkap, juga sebelum pernah disimpan. */
final readonly class GetLinkPage
{
    public function __construct(
        private SettingsService $settings,
    ) {}

    /** @return array{enabled: bool, title: string, bio: string, background: string, preset: string, color: string, image: string, links: list<array{label: string, url: string, active: bool}>} */
    public function handle(): array
    {
        $defaults = [
            'enabled' => true,
            'title' => Brand::NAME,
            'bio' => Brand::TAGLINE,
            'background' => 'video',
            'preset' => 'ink',
            'color' => '#111111',
            'image' => '',
            'links' => [
                ['label' => 'Shop', 'url' => '/shop', 'active' => true],
                ['label' => 'Instagram', 'url' => Brand::INSTAGRAM, 'active' => true],
                ['label' => 'WhatsApp', 'url' => Brand::WHATSAPP, 'active' => true],
            ],
        ];

        return array_merge($defaults, $this->settings->adminJson(LinkPageRules::KEY) ?? []);
    }
}
