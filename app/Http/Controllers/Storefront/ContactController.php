<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Contracts\View\View;

/** GET /contact (dulu contact.php). */
final readonly class ContactController
{
    public function __invoke(): View
    {
        return view('storefront.contact');
    }
}
