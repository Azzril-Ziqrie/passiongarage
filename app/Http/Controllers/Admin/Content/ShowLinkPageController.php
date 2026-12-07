<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\LinkPage\GetLinkPage;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-links */
final class ShowLinkPageController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetLinkPage $getLinkPage,
    ) {}

    public function __invoke(Request $request): View
    {
        $page = $this->getLinkPage->handle();
        // Setelah gagal validasi, tampilkan lagi isian terakhir.
        if ($request->old('title') !== null) {
            $page = array_merge($page, $request->old(), ['enabled' => (bool) $request->old('enabled'), 'links' => array_values($request->old('links', []))]);
        }

        return view('admin.content.links', $this->alerts($request) + ['page' => $page]);
    }
}
