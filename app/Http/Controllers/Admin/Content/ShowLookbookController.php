<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\BuildLookbookPage;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/lookbook (?year=). (dulu admin/lookbook.php) */
final class ShowLookbookController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly BuildLookbookPage $buildPage,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('admin.content.lookbook', $this->alerts($request) + $this->buildPage->handle((int) $request->query('year', '0')));
    }
}
