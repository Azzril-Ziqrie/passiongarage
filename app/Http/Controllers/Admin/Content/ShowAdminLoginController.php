<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Content;

use App\Services\AdminAuth;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * GET /admin/login (?next=halaman-admin). Sudah login → langsung ke halaman tujuan.
 * Belum ada password admin → form "Create password". (dulu admin/login.php)
 */
final class ShowAdminLoginController
{
    private const LOCAL_HOST_PATTERN = '/^(localhost|127\.0\.0\.1)(:\d+)?$/';

    public function __construct(
        private readonly AdminAuth $auth,
    ) {}

    public function __invoke(Request $request): View|RedirectResponse
    {
        $next = $this->auth->safeNext((string) $request->query('next', ''));

        if ($this->auth->isLoggedIn()) {
            return redirect(self::nextUrl($next));
        }

        $isLocal = preg_match(self::LOCAL_HOST_PATTERN, $request->getHttpHost()) === 1;

        return view('admin.content.login', [
            'next'      => $next,
            'error'     => (string) $request->session()->get('error', ''),
            'warnHttps' => !$this->auth->isHttps() && !$isLocal,
            'setupMode' => $this->auth->needsSetup(),
        ]);
    }

    /** "dashboard-orders.php?status=paid" / "dashboard-orders?status=paid" → /admin/dashboard-orders?status=paid */
    public static function nextUrl(string $next): string
    {
        return url('admin/' . preg_replace('/\.php(?=\?|$)/', '', $next, 1));
    }
}
