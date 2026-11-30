<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Hapus slide hero beserta fotonya. (dulu action delete di admin/dashboard-hero.php) */
final readonly class DeleteHeroSlide
{
    public function handle(int $slideId): ContentActionResult
    {
        if ($slideId <= 0) {
            return ContentActionResult::failure('Invalid slide id.');
        }

        try {
            $image = DB::transaction(function () use ($slideId): ?string {
                $image = DB::table('hero_slides')->where('id', $slideId)->lockForUpdate()->value('image');
                if ($image !== null) {
                    DB::table('hero_slides')->where('id', $slideId)->delete();
                }
                return $image === null ? null : (string) $image;
            });
        } catch (Throwable $e) {
            return ContentActionResult::failure('Delete failed: ' . $e->getMessage());
        }

        if ($image === null) {
            return ContentActionResult::failure('Slide not found.');
        }
        MediaFiles::delete($image);

        return ContentActionResult::success('Hero slide deleted.');
    }
}
