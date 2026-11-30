<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\BuildDashboardPage;
use App\Actions\Analytics\BuildAnalyticsReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin/dashboard-analytics (?days=7|30|90|0). (dulu admin/dashboard-analytics.php) */
final class ShowAnalyticsController
{
    public function __construct(
        private readonly BuildAnalyticsReport $buildReport,
    ) {}

    public function __invoke(Request $request): View
    {
        $days = BuildDashboardPage::normalizeDays((int) $request->query('days', (string) BuildDashboardPage::DEFAULT_DAYS));

        return view('admin.content.analytics', [
            'ranges' => BuildDashboardPage::RANGES,
            'days'   => $days,
            'report' => $this->buildReport->handle($days),
        ]);
    }
}
