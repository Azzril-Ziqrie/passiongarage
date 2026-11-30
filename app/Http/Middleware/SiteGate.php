<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\SiteLock\GetSiteLockSettings;
use App\Support\SiteLockRules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate untuk semua halaman storefront: password → pilih tujuan (Storefront / Admin). (dulu includes/site_gate.php)
 * Alias: `site.gate`. Kunci sesi sama dengan versi lama: site_unlocked (stamp password), site_entered.
 *
 * Form password POST ke URL halaman itu sendiri, jadi route storefront harus menerima POST juga:
 * pakai Route::storefront('/shop', Controller::class) (macro di AppServiceProvider: GET|HEAD|POST + site.gate).
 */
final readonly class SiteGate
{
    public const SESSION_UNLOCKED = 'site_unlocked';

    public const SESSION_ENTERED = 'site_entered';

    private const ENTER_PARAM = 'enter';

    private const ENTER_STORE = 'store';

    public function __construct(
        private GetSiteLockSettings $getSiteLockSettings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Aktif/nonaktif, password, dan teks diatur di admin → Site lock.
        $siteLock = $this->getSiteLockSettings->handle();
        if (! $siteLock['enabled']) {
            return $next($request);
        }

        $lockError = false;
        $password = $request->isMethod('POST') ? $request->request->get('site_password') : null;
        if ($password !== null) {
            if (SiteLockRules::verify($siteLock, (string) $password)) {
                $request->session()->regenerate(true);
                $request->session()->put(self::SESSION_UNLOCKED, SiteLockRules::stamp($siteLock));
                $request->session()->forget(self::SESSION_ENTERED);

                return redirect($request->getRequestUri());
            }
            $lockError = true;
        }

        // Sesi lama tidak berlaku lagi setelah password diganti dari admin.
        $unlocked = $request->session()->get(self::SESSION_UNLOCKED) === SiteLockRules::stamp($siteLock);

        // Pilihan "Storefront": tandai sesi, lalu masuk ke halaman yang sama tanpa ?enter.
        if ($unlocked && (string) $request->query(self::ENTER_PARAM, '') === self::ENTER_STORE) {
            $request->session()->put(self::SESSION_ENTERED, true);
            $query = $request->query();
            unset($query[self::ENTER_PARAM]);
            $path = (string) strtok($request->getRequestUri(), '?');

            return redirect($path.($query ? '?'.http_build_query($query) : ''));
        }

        if ($unlocked && $request->session()->get(self::SESSION_ENTERED)) {
            return $next($request); // lanjut render halaman
        }

        return response()
            ->view('site-gate', [
                'siteLock' => $siteLock,
                'unlocked' => $unlocked,
                'lockError' => $lockError,
            ], $unlocked ? 200 : 401)
            ->header('Cache-Control', 'no-store');
    }
}
