<?php

declare(strict_types=1);

/**
 * Helper global untuk view (autoload lewat composer.json "files").
 * Nama sengaja sama dengan fungsi PHP native lama supaya view yang di-port tetap mudah dibaca.
 * Logikanya ada di kelas (CurrencyService, Pricing, ProductCard, …); fungsi di sini hanya pembungkus.
 */

use App\Services\CurrencyService;
use App\Support\Pricing;
use App\Support\ProductCard;
use Illuminate\Contracts\Support\Arrayable;

if (! function_exists('dd_row')) {
    /**
     * Baris DB (array, stdClass, atau Model Eloquent) → array asosiatif.
     * Dipakai semua service supaya menerima hasil query builder maupun model.
     */
    function dd_row(mixed $value): array
    {
        return match (true) {
            is_array($value) => $value,
            $value instanceof Arrayable => $value->toArray(),
            is_object($value) => get_object_vars($value),
            default => [],
        };
    }
}

if (! function_exists('esc')) {
    /** htmlspecialchars(ENT_QUOTES, UTF-8) — sama dengan esc() lama. Di Blade cukup pakai {{ }}. */
    function esc(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('sentenceCase')) {
    /** Sentence case: huruf pertama kapital, sisanya kecil ("new" / "NEW" → "New", "SHORT SLEEVE" → "Short sleeve"). */
    function sentenceCase(string $text): string
    {
        $text = trim($text);

        return mb_strtoupper(mb_substr($text, 0, 1)).mb_strtolower(mb_substr($text, 1));
    }
}

if (! function_exists('uploadRoot')) {
    /**
     * Folder induk hasil upload (foto produk, hero, blog, bukti bayar, dll):
     *  1. UPLOADS_PATH di .env kalau diisi;
     *  2. produksi: ../passion-uploads (satu tingkat di atas folder project = di luar public_html), dibuat otomatis
     *     dan hanya dipakai kalau bisa ditulis;
     *  3. selain itu public/ (lokal) — perilaku lama.
     * Folder di luar repo tidak disentuh auto-deploy git, jadi upload tidak ikut terhapus.
     */
    function uploadRoot(): string
    {
        static $cache = [];
        $key = base_path();
        if (isset($cache[$key])) {
            return $cache[$key];
        }

        $configured = rtrim((string) config('filesystems.uploads_root'), '/\\');
        if ($configured !== '') {
            return $cache[$key] = $configured;
        }
        if (app()->isProduction()) {
            $outside = dirname(base_path()).DIRECTORY_SEPARATOR.'passion-uploads';
            if ((is_dir($outside) || @mkdir($outside, 0775, true)) && is_writable($outside)) {
                return $cache[$key] = $outside;
            }
        }

        return $cache[$key] = rtrim(public_path(), '/\\');
    }
}

if (! function_exists('uploadPath')) {
    /** Path absolut file upload dari path relatif web, mis. uploadPath('assets/images/products/x.jpg'). */
    function uploadPath(string $relative = ''): string
    {
        return $relative === '' ? uploadRoot() : uploadRoot().DIRECTORY_SEPARATOR.ltrim($relative, '/\\');
    }
}

if (! function_exists('siteAsset')) {
    /** URL aset di public/ + ?v=mtime supaya cache browser ikut berganti saat file berubah. */
    function siteAsset(string $path): string
    {
        $absolute = is_file(public_path($path)) ? public_path($path) : uploadPath($path);

        return asset($path).(is_file($absolute) ? '?v='.filemtime($absolute) : '');
    }
}

if (! function_exists('ddFormatMoney')) {
    /** Lihat CurrencyService::formatMoney(). */
    function ddFormatMoney(float|int|string|null $amount, string $currency = CurrencyService::BASE_CURRENCY): string
    {
        return app(CurrencyService::class)->formatMoney((float) $amount, $currency);
    }
}

if (! function_exists('ddFormatDisplay')) {
    /** Lihat CurrencyService::formatDisplay(). */
    function ddFormatDisplay(float|int|string|null $usd): string
    {
        return app(CurrencyService::class)->formatDisplay((float) $usd);
    }
}

if (! function_exists('ddDisplayCurrency')) {
    /** Lihat CurrencyService::displayCurrency(). */
    function ddDisplayCurrency(): string
    {
        return app(CurrencyService::class)->displayCurrency();
    }
}

if (! function_exists('productPriceView')) {
    /** Lihat Pricing::priceView(): ['original','final','hasDiscount','discountPct']. */
    function productPriceView(array|object $product): array
    {
        return app(Pricing::class)->priceView($product);
    }
}

if (! function_exists('renderProductCard')) {
    /** HTML satu kartu produk (grid beranda & shop). Lihat ProductCard::render(). Di Blade: {!! renderProductCard($p) !!} */
    function renderProductCard(array|object $product): string
    {
        return app(ProductCard::class)->render($product);
    }
}
