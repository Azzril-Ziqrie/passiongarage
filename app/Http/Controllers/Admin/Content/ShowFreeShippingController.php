<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\FreeShipping\GetFreeShippingSettings;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use App\Support\FreeShippingRules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-free-shipping (dulu admin/dashboard-free-shipping.php). */
final class ShowFreeShippingController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetFreeShippingSettings $getSettings,
    ) {}

    public function __invoke(Request $request): View
    {
        $settings = $this->getSettings->handle();

        return view('admin.content.free-shipping', $this->alerts($request) + [
            'fs'      => $settings,
            'summary' => FreeShippingRules::summary($settings),
        ]);
    }
}
