<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Support\Brand;
use Illuminate\Contracts\View\View;

/** GET /about (dulu about.php): pernyataan brand jadi judul halaman, sisanya paragraf. */
final readonly class AboutController
{
    public function __invoke(): View
    {
        $copy     = Brand::aboutCopy();
        $headline = array_shift($copy);

        return view('storefront.about', ['copy' => $copy, 'headline' => $headline]);
    }
}
