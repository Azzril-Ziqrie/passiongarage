<?php

declare(strict_types=1);

use App\Http\Middleware\AdminAuthenticate;
use App\Http\Middleware\AutoMigrate;
use App\Http\Middleware\ClearStaleRouteCache;
use App\Http\Middleware\LegacyPhpRedirect;
use App\Http\Middleware\SiteGate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // GET /shop.php → 301 /shop, /index → / (dulu .htaccess)
        $middleware->prepend(LegacyPhpRedirect::class);
        // Migrasi otomatis setelah deploy (hosting tanpa SSH); lihat AutoMigrate.
        $middleware->prepend(AutoMigrate::class);
        // Cache route basi dihapus otomatis setelah deploy.
        $middleware->prepend(ClearStaleRouteCache::class);

        $middleware->alias([
            'site.gate' => SiteGate::class,           // password gate storefront (dulu includes/site_gate.php)
            'admin.auth' => AdminAuthenticate::class,  // halaman admin (dulu admin/_guard.php)
            'admin' => AdminAuthenticate::class,
        ]);

        // Endpoint yang dipanggil fetch() dari public/assets/js/*.js / pihak luar tanpa token CSRF.
        // Bentuk tanpa dan dengan .php keduanya dikecualikan (JS lama memanggil "sync-cart.php" dst).
        // Agen lain boleh MENAMBAH entri di sini — jangan hapus entri yang sudah ada.
        $middleware->validateCsrfTokens(except: [
            'kasera-webhook', 'kasera-webhook.php',
            'paypal-*',
            'auth_api', 'auth_api.php',
            'newsletter', 'newsletter.php',
            'sync-cart', 'sync-cart.php',
            'add-to-cart', 'add-to-cart.php',
            'set-currency', 'set-currency.php',
            'config/*',
            'admin/update_sort', 'admin/update_sort.php',
            'admin/payment-*',
            // Checkout: form & fetch() lama (qty/hapus/promo/detail pembayar/metode Kasera) tanpa token CSRF.
            'checkout', 'checkout.php',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Upload melebihi post_max_size: kembali ke form admin dengan pesan, bukan halaman 413 kosong.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            return $request->is('admin/*')
                ? redirect()->to(strtok(url()->previous(), '?').'?too_large=1', 303)
                : null;
        });
    })->create();
