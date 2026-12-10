<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hapus cache route yang basi setelah deploy (hosting tanpa SSH). Tanpa ini halaman baru dianggap tidak ada.
 *
 * Isi file di routes/ dibandingkan dengan penanda di storage/framework/routes.state; kalau berubah,
 * cache route dihapus. Berlaku mulai request berikutnya, karena route sudah dimuat sebelum middleware.
 */
final class ClearStaleRouteCache
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->runningUnitTests()) {
            $this->clearIfChanged();
        }

        return $next($request);
    }

    private function clearIfChanged(): void
    {
        $files = array_merge(glob(base_path('routes/*.php')) ?: [], glob(base_path('routes/web/*.php')) ?: []);
        $signature = md5(implode('|', array_map(static fn (string $f): string => (string) md5_file($f), $files)));
        $state = storage_path('framework/routes.state');

        if (is_file($state) && @file_get_contents($state) === $signature) {
            return;
        }

        $cache = app()->getCachedRoutesPath();
        // Gagal menghapus → jangan tulis penanda, supaya dicoba lagi.
        if (is_file($cache) && ! @unlink($cache)) {
            return;
        }
        @file_put_contents($state, $signature);
    }
}
