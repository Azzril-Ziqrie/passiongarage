<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\FreeShipping\GetFreeShippingSettings;
use App\Support\FreeShippingRules;
use Illuminate\Contracts\View\View;

/** GET /shipping (dulu shipping.php) + catatan gratis ongkir dari dashboard admin. */
final readonly class ShippingController
{
    public function __construct(
        private GetFreeShippingSettings $getFreeShippingSettings,
    ) {}

    public function __invoke(): View
    {
        return view('storefront.shipping', [
            'freeShippingNote' => FreeShippingRules::summary($this->getFreeShippingSettings->handle()),
        ]);
    }
}
