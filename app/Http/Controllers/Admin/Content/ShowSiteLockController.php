<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\SiteLock\GetSiteLockSettings;
use App\Http\Controllers\Admin\Content\Concerns\ReadsFlashAlerts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-site-lock (dulu admin/dashboard-site-lock.php). */
final class ShowSiteLockController
{
    use ReadsFlashAlerts;

    public function __construct(
        private readonly GetSiteLockSettings $getSettings,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('admin.content.site-lock', $this->alerts($request) + ['lock' => $this->getSettings->handle()]);
    }
}
