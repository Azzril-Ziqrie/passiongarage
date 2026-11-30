<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Simpan gambar upload apa adanya (tanpa kompresi) ke folder di public/, nama uniqid($prefix, true).ext.
 * Dipakai artikel blog (dulu blogUploadImage()) dan lookbook (dulu uploadLookbookImage()).
 * Pesan error bisa diatur per pemanggil supaya sama persis dengan versi lama.
 */
final readonly class StoreOriginalImage
{
    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * @param string $dirWeb folder relatif terhadap public/ (berakhiran /), mis. "uploads/blogs/"
     * @param array{upload_failed: string, type: string, move: string} $messages ":code" diganti kode error upload
     * @return string path relatif untuk disimpan di DB
     * @throws RuntimeException
     */
    public function handle(UploadedFile $file, string $dirWeb, string $prefix, array $messages): string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new RuntimeException(str_replace(':code', (string) $file->getError(), $messages['upload_failed']));
        }

        $mime = $this->detectMime((string) $file->getRealPath());
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException($messages['type']);
        }

        $dirAbs = public_path($dirWeb);
        if (!is_dir($dirAbs)) {
            @mkdir($dirAbs, 0777, true);
        }

        $filename = uniqid($prefix, true) . '.' . self::ALLOWED_MIME[$mime];
        try {
            $file->move($dirAbs, $filename);
        } catch (\Throwable $e) {
            throw new RuntimeException($messages['move']);
        }

        return $dirWeb . $filename;
    }

    /** Hapus file di bawah public/ (path relatif dari DB). */
    public function delete(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $absolute = public_path(ltrim($relativePath, '/'));
        if (is_file($absolute)) {
            @unlink($absolute);
        }
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = (string) finfo_file($finfo, $path);
        finfo_close($finfo);
        return $mime;
    }
}
