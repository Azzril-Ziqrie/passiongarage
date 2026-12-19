<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Actions\Media\StoreUploadedMedia;
use App\Http\Payloads\Admin\Content\HeroSlidePayload;
use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ubah slide hero; foto baru (opsional) menggantikan dan menghapus foto lama.
 * (dulu action update di admin/dashboard-hero.php)
 */
final readonly class UpdateHeroSlide
{
    public function __construct(
        private StoreUploadedMedia $storeImage,
    ) {}

    public function handle(HeroSlidePayload $payload): ContentActionResult
    {
        if ($payload->slideId <= 0) {
            return ContentActionResult::failure('Invalid slide id.');
        }

        try {
            $outcome = DB::transaction(function () use ($payload): array {
                $oldImage = DB::table('hero_slides')->where('id', $payload->slideId)->lockForUpdate()->value('image');
                if ($oldImage === null) {
                    return [false, null, null];
                }
                $newImage = $this->storeImage->handle(
                    $payload->image,
                    uploadPath(CreateHeroSlide::UPLOAD_DIR),
                    CreateHeroSlide::UPLOAD_DIR,
                    CreateHeroSlide::PREFIX,
                    CreateHeroSlide::MAX_WIDTH,
                ) ?? (string) $oldImage;

                $columns = $payload->toArray() + ['image' => $newImage];
                if ($newImage !== (string) $oldImage) {
                    $columns['image_mobile'] = null; // versi HP milik file lama tidak berlaku lagi
                }
                DB::table('hero_slides')->where('id', $payload->slideId)->update($columns);

                return [true, (string) $oldImage, $newImage];
            });
        } catch (Throwable $e) {
            return ContentActionResult::failure('Update failed: ' . $e->getMessage());
        }

        [$found, $previous, $current] = $outcome;
        if (!$found) {
            return ContentActionResult::failure('Slide not found.');
        }
        if ($current !== $previous) {
            MediaFiles::delete($previous);
        }

        return ContentActionResult::success('Hero slide updated successfully.');
    }
}
