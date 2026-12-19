<?php

declare(strict_types=1);

namespace App\Support;

/**
 * File media di public/. (dulu deleteMediaFile() & storedImageSize() di includes/media_upload.php)
 */
final readonly class MediaFiles
{
    /** Hanya file di bawah folder ini yang boleh dihapus. */
    public const DELETABLE_ROOT = 'assets/images/';

    /** Video yang bisa di-upload (MIME → ekstensi). */
    public const VIDEO_MIME = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    /** Banner bawaan repo tidak ikut dihapus: dipakai juga sebagai og:image. */
    private const BUILT_IN = '~^assets/images/hero/banner-\d+(-960)?\.jpg$~';

    public static function isVideo(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::VIDEO_MIME, true);
    }

    /** File bawaan repo ada di public/, hasil upload bisa di luar public/ (produksi). */
    public static function exists(string $relativePath): bool
    {
        $relativePath = ltrim($relativePath, '/');

        return is_file(public_path($relativePath)) || is_file(uploadPath($relativePath));
    }

    /** Hapus file media di bawah assets/images saja (tidak pernah keluar folder itu). */
    public static function delete(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, self::DELETABLE_ROOT) || str_contains($relativePath, '..') || preg_match(self::BUILT_IN, $relativePath)) {
            return;
        }
        $absolute = uploadPath($relativePath);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** [lebar, tinggi] gambar tersimpan (path relatif public/), atau [null, null]. */
    public static function imageSize(string $relativePath): array
    {
        $info = @getimagesize(uploadPath($relativePath));

        return $info ? [(int) $info[0], (int) $info[1]] : [null, null];
    }
}
