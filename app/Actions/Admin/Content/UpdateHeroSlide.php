<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Actions\Media\StoreUploadedImage;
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
        private StoreUploadedImage $storeImage,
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
                    public_path(CreateHeroSlide::UPLOAD_DIR),
                    CreateHeroSlide::UPLOAD_DIR,
                    CreateHeroSlide::PREFIX,
                    CreateHeroSlide::MAX_WIDTH,
                ) ?? (string) $oldImage;

                DB::table('hero_slides')->where('id', $payload->slideId)->update($payload->toArray() + ['image' => $newImage]);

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
