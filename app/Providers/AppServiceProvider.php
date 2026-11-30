<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\AdminAuth;
use App\Services\CurrencyService;
use App\Services\KaseraClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /** Service dengan cache per request (kurs, hash admin, metode Kasera) — satu instance per request. */
    private const SINGLETONS = [
        CurrencyService::class,
        AdminAuth::class,
        KaseraClient::class,
    ];

    public function register(): void
    {
        foreach (self::SINGLETONS as $class) {
            $this->app->singleton($class);
        }
    }

    public function boot(): void
    {
        // Cegah lazy loading / atribut hilang saat development; produksi tetap longgar.
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->registerRouteMacros();
    }

    private function registerRouteMacros(): void
    {
        /*
         * Halaman storefront di balik site gate: GET|HEAD|POST (form password gate POST ke URL halaman itu sendiri)
         * + middleware site.gate. Contoh: Route::storefront('/shop', Shop\IndexController::class)->name('shop');
         */
        Route::macro('storefront', function (string $uri, mixed $action): RouteDefinition {
            return Route::match(['GET', 'HEAD', 'POST'], $uri, $action)->middleware('site.gate');
        });

        /*
         * Endpoint POST lama yang dipanggil JS dengan dan tanpa ".php" (mis. sync-cart.php):
         * mendaftarkan "/sync-cart" dan "/sync-cart.php" ke action yang sama. Mengembalikan route tanpa .php.
         */
        Route::macro('legacyPost', function (string $uri, mixed $action): RouteDefinition {
            $uri = rtrim($uri, '/');
            Route::post($uri.'.php', $action);

            return Route::post($uri, $action);
        });
    }
}
