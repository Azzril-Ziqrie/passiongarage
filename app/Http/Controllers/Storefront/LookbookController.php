<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\Storefront\FetchLookbookYearGroups;
use Illuminate\Contracts\View\View;

/** GET /lookbook (dulu lookbook.php). */
final readonly class LookbookController
{
    public function __construct(
        private FetchLookbookYearGroups $fetchYearGroups,
    ) {}

    public function __invoke(): View
    {
        return view('storefront.lookbook', ['yearGroups' => $this->fetchYearGroups->handle()]);
    }
}
