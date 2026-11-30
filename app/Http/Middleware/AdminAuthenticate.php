<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\AdminAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga halaman admin (dulu admin/_guard.php). Alias: `admin.auth` (juga `admin`).
 * Belum login → alihkan ke /admin/login?next=… (atau balas 401 JSON untuk request AJAX).
 * Semua respons admin diberi Cache-Control: no-store.
 *
 * Jangan pasang di route /admin/login & /admin/logout.
 */
final readonly class AdminAuthenticate
{
    public function __construct(
        private AdminAuth $auth,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->auth->isLoggedIn()) {
            if ($this->isAjax($request)) {
                return response()->json(['success' => false, 'message' => 'Not authenticated.'], 401);
            }

            $self = basename($request->getPathInfo());
            $query = (string) $request->getQueryString();
            $nextPage = $request->isMethod('GET') ? $self.($query !== '' ? '?'.$query : '') : '';

            return redirect(url('admin/login').($nextPage !== '' ? '?next='.urlencode($nextPage) : ''));
        }

        $response = $next($request);
        // Halaman admin jangan di-cache browser/proxy
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    private function isAjax(Request $request): bool
    {
        $accept = (string) $request->header('Accept', '');
        $ctype = (string) $request->header('Content-Type', '');

        return stripos($accept, 'json') !== false || stripos($ctype, 'json') !== false
            || $request->header('X-Requested-With') === 'XMLHttpRequest';
    }
}
