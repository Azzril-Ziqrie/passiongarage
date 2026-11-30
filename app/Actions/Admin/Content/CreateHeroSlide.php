<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Actions\Media\StoreUploadedImage;
use App\Http\Payloads\Admin\Content\HeroSlidePayload;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Slide hero baru. Foto dikompres ke WEBP (lebar maks 2200px) di public/assets/images/hero/ (nama hero_<uniqid>).
 * (dulu action create di admin/dashboard-hero.php)
 */
final readonly class CreateHeroSlide
{
    public const UPLOAD_DIR = 'assets/images/hero/';
    public const PREFIX     = 'hero_';
    public const MAX_WIDTH  = 2200;

    public function __construct(
        private StoreUploadedImage $storeImage,
    ) {}

    public function handle(HeroSlidePayload $payload): ContentActionResult
    {
        try {
            $path = $this->storeImage->handle($payload->image, public_path(self::UPLOAD_DIR), self::UPLOAD_DIR, self::PREFIX, self::MAX_WIDTH);
            if ($path === null) {
                return ContentActionResult::failure('Image upload failed.');
            }
            DB::table('hero_slides')->insert($payload->toArray() + ['image' => $path]);

            return ContentActionResult::success('Hero slide created successfully.');
        } catch (Throwable $e) {
            return ContentActionResult::failure('Upload failed: ' . $e->getMessage());
        }
    }
}
