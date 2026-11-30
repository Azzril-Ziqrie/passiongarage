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

    /** Hapus file media di bawah assets/images saja (tidak pernah keluar folder itu). */
    public static function delete(?string $relativePath): void
    {
        if (! $relativePath || ! str_starts_with($relativePath, self::DELETABLE_ROOT) || str_contains($relativePath, '..')) {
            return;
        }
        $absolute = public_path($relativePath);
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /** [lebar, tinggi] gambar tersimpan (path relatif public/), atau [null, null]. */
    public static function imageSize(string $relativePath): array
    {
        $info = @getimagesize(public_path($relativePath));

        return $info ? [(int) $info[0], (int) $info[1]] : [null, null];
    }
}
