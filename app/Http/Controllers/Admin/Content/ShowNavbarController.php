<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Catalog\FetchAdminCategories;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-navbar — pilih kategori yang jadi menu sendiri di navbar. */
final class ShowNavbarController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly FetchAdminCategories $fetchCategories,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('admin.content.navbar', $this->alerts($request) + [
            'categories' => $this->fetchCategories->handle(),
        ]);
    }
}
