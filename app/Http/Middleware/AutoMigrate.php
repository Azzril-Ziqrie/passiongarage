<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Jalankan migrasi yang belum jalan secara otomatis setelah deploy (hosting tanpa SSH).
 *
 * Murah: tiap request hanya membandingkan daftar nama file migrasi dengan penanda di
 * storage/framework/migrations.state (tanpa query database). Hanya kalau daftarnya berubah,
 * `migrate --force` dijalankan sekali, dengan kunci file supaya request bersamaan tidak
 * menjalankannya ganda. Migrasi di proyek ini bersifat menambah (cek dulu sebelum mengubah).
 * Gagal → dicatat di log dan dicoba lagi paling cepat 5 menit kemudian.
 * Matikan dengan AUTO_MIGRATE=false di .env.
 */
final class AutoMigrate
{
    private const RETRY_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        if (config('app.auto_migrate', true) && ! app()->runningUnitTests()) {
            $this->migrateIfNeeded();
        }

        return $next($request);
    }

    private function migrateIfNeeded(): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        $signature = md5(implode('|', array_map('basename', $files)));
        $state = storage_path('framework/migrations.state');

        if ($this->readState($state, $signature)) {
            return;
        }

        $lock = @fopen(storage_path('framework/migrations.lock'), 'c');
        if ($lock === false || ! flock($lock, LOCK_EX)) {
            return;
        }
        try {
            // Request lain mungkin sudah selesai saat kita menunggu kunci.
            if ($this->readState($state, $signature)) {
                return;
            }
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('config:clear');
            @file_put_contents($state, $signature."\nok");
            Log::info('[auto-migrate] done: '.trim(Artisan::output()));
        } catch (Throwable $e) {
            @file_put_contents($state, $signature."\nfailed ".time());
            Log::error('[auto-migrate] failed: '.$e->getMessage());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** true kalau migrasi untuk daftar file ini sudah beres (atau baru saja gagal dan masih masa tunggu). */
    private function readState(string $path, string $signature): bool
    {
        $content = is_file($path) ? (string) @file_get_contents($path) : '';
        [$saved, $status] = array_pad(explode("\n", $content, 2), 2, '');
        if ($saved !== $signature) {
            return false;
        }
        if ($status === 'ok') {
            return true;
        }

        return str_starts_with($status, 'failed ') && time() - (int) substr($status, 7) < self::RETRY_SECONDS;
    }
}
