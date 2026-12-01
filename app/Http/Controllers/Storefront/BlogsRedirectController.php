<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** GET /research, /blog (+ .php) → 301 /blogs dengan query string (?id=…) ikut. */
final class BlogsRedirectController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect(url('blogs').($query ? '?'.$query : ''), 301);
    }
}
