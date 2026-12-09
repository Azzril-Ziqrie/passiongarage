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

if (! function_exists('uploadPath')) {
    /**
     * Lokasi file hasil upload (foto produk, hero, blog, bukti bayar, dll).
     * Default public/ (dev lokal). Di produksi isi UPLOADS_PATH di .env dengan folder
     * DI LUAR web root & di luar folder git, supaya deploy tidak pernah menghapusnya.
     */
    function uploadPath(string $relative = ''): string
    {
        $root = rtrim((string) config('filesystems.uploads_root'), '/\\');

        return $relative === '' ? $root : $root.DIRECTORY_SEPARATOR.ltrim($relative, '/\\');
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
