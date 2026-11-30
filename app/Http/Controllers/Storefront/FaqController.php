<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Contracts\View\View;

/** GET /faq (dulu faq.php). */
final readonly class FaqController
{
    public function __invoke(): View
    {
        return view('storefront.faq');
    }
}
