<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Actions\Admin\Content\BuildDashboardPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** GET /admin dan /admin/dashboard (?days=7|30|90|0). (dulu admin/dashboard.php) */
final class ShowDashboardController
{
    public function __construct(
        private readonly BuildDashboardPage $buildPage,
    ) {}

    public function __invoke(Request $request): View
    {
        $pwMessage = (string) $request->session()->get('pw_message', '');
        $pwError   = (string) $request->session()->get('pw_error', '');

        return view('admin.content.dashboard', $this->buildPage->handle((int) $request->query('days', (string) BuildDashboardPage::DEFAULT_DAYS)) + [
            'pwMessage' => $pwMessage,
            'pwError'   => $pwError,
            'pwOpen'    => $pwMessage !== '' || $pwError !== '',
        ]);
    }
}
