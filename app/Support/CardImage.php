<?php

declare(strict_types=1);

namespace App\Support;

use App\Actions\Media\StoreUploadedImage;
use Throwable;

/**
 * Versi kecil foto produk untuk kartu (foto.webp → foto_sm.webp di folder yang sama; JPG/PNG kalau GD tanpa WEBP), supaya beranda tidak berat.
 * Dibuat otomatis saat kartu pertama kali ditampilkan, jadi foto lama ikut tanpa perintah SSH. Pembuatan dibatasi
 * BUDGET detik per request; sisanya menyusul di kunjungan berikutnya, sementara itu foto asli yang dipakai.
 */
final class CardImage
{
    public const WIDTH = 720;

    private const BUDGET = 1.5;          // detik

    private const MAX_PIXELS = 24_000_000; // di atas ini dilewati supaya memori hosting tidak habis

    private static float $spent = 0;

    /** $path = path relatif dari DB. Mengembalikan path versi kecil, atau $path apa adanya kalau tidak bisa. */
    public static function for(string $path): string
    {
        if (! preg_match('~^(assets/images/products/[^/?]+)\.(jpe?g|png|webp)$~i', $path, $m) || ! function_exists('imagecreatefromstring')) {
            return $path;
        }

        foreach (['webp', 'jpg', 'png'] as $ext) {
            $small = $m[1].'_sm.'.$ext;
            if (is_file(public_path($small)) || is_file(uploadPath($small))) {
                return $small;
            }
        }

        $source = is_file(public_path($path)) ? public_path($path) : uploadPath($path);
        if (self::$spent >= self::BUDGET || ! is_file($source) || ! is_writable(dirname($source))) {
            return $path;
        }

        $info = @getimagesize($source);
        if (! $info || $info[0] <= self::WIDTH || $info[0] * $info[1] > self::MAX_PIXELS) {
            return $path;
        }

        $start = microtime(true);
        $tmpBase = dirname($source).'/'.uniqid('tmp_', true);
        try {
            $ext = (new StoreUploadedImage)->saveResized($source, $info['mime'], $tmpBase, self::WIDTH);
            $small = $m[1].'_sm.'.$ext;
            $ok = $ext !== null && rename($tmpBase.'.'.$ext, dirname($source).'/'.basename($small));
        } catch (Throwable) {
            $ok = false;
        }
        self::$spent += microtime(true) - $start;

        return $ok ? $small : $path;
    }
}
