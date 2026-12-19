<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Support\MediaFiles;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/** Upload admin yang menerima foto, GIF, atau video. Foto/GIF diteruskan ke StoreUploadedImage; video disimpan apa adanya. */
final readonly class StoreUploadedMedia
{
    public const VIDEO_MAX_BYTES = 35 * 1024 * 1024;

    public function __construct(
        private StoreUploadedImage $storeImage,
    ) {}

    public function handle(?UploadedFile $file, string $dirAbs, string $dirWeb, string $prefix, int $maxWidth, ?float $aspect = null): ?string
    {
        if ($file !== null && in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new RuntimeException('File is too large (server limit '.ini_get('upload_max_filesize').').');
        }
        $mime = $file !== null && $file->getError() === UPLOAD_ERR_OK ? $this->storeImage->mime($file->getPathname()) : '';
        if (! str_starts_with($mime, 'video/')) {
            return $this->storeImage->handle($file, $dirAbs, $dirWeb, $prefix, $maxWidth, $aspect);
        }
        if (! isset(MediaFiles::VIDEO_MIME[$mime])) {
            throw new RuntimeException('Only MP4 or WEBM video is supported. Please convert this video to MP4.');
        }
        if ((int) $file->getSize() > self::VIDEO_MAX_BYTES) {
            throw new RuntimeException('Video is too large (max 35 MB). Please compress it first.');
        }

        $target = uniqid($prefix, true).'.'.MediaFiles::VIDEO_MIME[$mime];
        try {
            $file->move($dirAbs, $target);
        } catch (\Throwable) {
            throw new RuntimeException('Failed to save video. Check that the upload folder is writable.');
        }

        return $dirWeb.$target;
    }
}
