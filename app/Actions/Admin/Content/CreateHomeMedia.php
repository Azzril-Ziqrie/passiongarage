<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Actions\Media\StoreUploadedMedia;
use App\Http\Payloads\Admin\Content\HomeMediaPayload;
use App\Support\HomeMediaRenderer;
use App\Support\MediaFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Item homepage media baru (foto → WEBP lebar maks 1600px, GIF apa adanya) di public/assets/images/home/.
 * Penempatan "journal" dipotong tengah ke 16:9. (dulu action create di admin/dashboard-home-media.php)
 */
final readonly class CreateHomeMedia
{
    public const UPLOAD_DIR = 'assets/images/home/';
    public const PREFIX     = 'home_';
    public const MAX_WIDTH  = 1600;

    public function __construct(
        private StoreUploadedMedia $storeImage,
    ) {}

    public function handle(HomeMediaPayload $payload): ContentActionResult
    {
        try {
            $media = $this->store($payload->media, $payload->placement);
            if ($media === null) {
                throw new RuntimeException('Please choose a photo, GIF or video.');
            }
            [$width, $height] = MediaFiles::imageSize($media);
            DB::table('home_media')->insert($payload->toArray() + [
                'media'  => $media,
                'width'  => $width,
                'height' => $height,
            ]);

            return ContentActionResult::success('Item added.');
        } catch (Throwable $e) {
            return ContentActionResult::failure($e->getMessage());
        }
    }

    /** Simpan file upload (atau null bila tidak ada file); dipakai juga UpdateHomeMedia. */
    public function store(?UploadedFile $file, string $placement): ?string
    {
        $aspect = $placement === HomeMediaRenderer::JOURNAL_PLACEMENT ? HomeMediaRenderer::JOURNAL_ASPECT : null;

        return $this->storeImage->handle($file, uploadPath(self::UPLOAD_DIR), self::UPLOAD_DIR, self::PREFIX, self::MAX_WIDTH, $aspect);
    }
}
