<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Contracts\View\View;

/** GET /privacy (dulu privacy.php). */
final readonly class PrivacyController
{
    public function __invoke(): View
    {
        return view('storefront.privacy');
    }
}
