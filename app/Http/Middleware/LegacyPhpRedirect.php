<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti aturan .htaccess lama (middleware global):
 *  - GET/HEAD /index atau /index.php (juga /dir/index.php) → 301 ke direktorinya ("/").
 *  - GET/HEAD ke URL .php mana pun → 301 ke URL yang sama tanpa ekstensi (/shop.php → /shop,
 *    /product.php?slug=abc → /product?slug=abc).
 * POST tidak dialihkan (form, PayPal, webhook, AJAX tetap sampai) — route POST lama perlu didaftarkan
 * dengan dan tanpa .php (lihat macro Route::legacyPost). Endpoint AJAX /config/*.php dikecualikan.
 */
final readonly class LegacyPhpRedirect
{
    /** Endpoint yang dipanggil JS dengan .php dan TIDAK boleh dialihkan. */
    private const EXCLUDED = [
        'config/get-domestic-destinations.php',
        'config/get-international-destinations.php',
        'config/get-intl-countries.php',
        'config/calculate-domestic-shipping.php',
        'config/calculate-intl-shipping.php',
        'config/calculate-shipping.php',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = ltrim($request->getPathInfo(), '/');
        $query = $request->getQueryString();
        $suffix = $query !== null && $query !== '' ? '?'.$query : '';

        if (preg_match('#^(.*?/)?index(\.php)?$#i', $path, $m) === 1) {
            $directory = $m[1] ?? '';

            return redirect(rtrim(url($directory), '/').'/'.$suffix, 301);
        }

        if (str_ends_with(strtolower($path), '.php') && ! in_array(strtolower($path), self::EXCLUDED, true)) {
            return redirect(url(substr($path, 0, -4)).$suffix, 301);
        }

        return $next($request);
    }
}
