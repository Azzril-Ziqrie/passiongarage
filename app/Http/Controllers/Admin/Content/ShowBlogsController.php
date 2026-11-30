<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\BuildBlogsPage;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-blogs (?edit=id). (dulu admin/dashboard-blogs.php) */
final class ShowBlogsController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly BuildBlogsPage $buildPage,
    ) {}

    public function __invoke(Request $request): View
    {
        $editId = $request->query->has('edit') ? (int) $request->query('edit') : null;

        return view('admin.content.blogs', $this->alerts($request) + $this->buildPage->handle($editId));
    }
}
