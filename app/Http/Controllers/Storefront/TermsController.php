<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Contracts\View\View;

/** GET /terms (dulu terms.php). */
final readonly class TermsController
{
    public function __invoke(): View
    {
        return view('storefront.terms');
    }
}
