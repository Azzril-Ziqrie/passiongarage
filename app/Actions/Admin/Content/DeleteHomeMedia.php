<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Hapus item homepage media beserta filenya. (dulu action delete di admin/dashboard-home-media.php) */
final readonly class DeleteHomeMedia
{
    public function handle(int $itemId): ContentActionResult
    {
        if ($itemId <= 0) {
            return ContentActionResult::silent();
        }

        try {
            $media = DB::table('home_media')->where('id', $itemId)->value('media');
            if ($media === null) {
                return ContentActionResult::silent();
            }
            DB::table('home_media')->where('id', $itemId)->delete();
            MediaFiles::delete((string) $media);

            return ContentActionResult::success('Item deleted.');
        } catch (Throwable $e) {
            return ContentActionResult::failure($e->getMessage());
        }
    }
}
