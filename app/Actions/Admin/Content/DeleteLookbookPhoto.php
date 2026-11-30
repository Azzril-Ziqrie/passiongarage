<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;
use Throwable;

/** Hapus satu foto lookbook beserta filenya. (dulu action delete_photo di admin/lookbook.php) */
final readonly class DeleteLookbookPhoto
{
    public function __construct(
        private StoreOriginalImage $images,
    ) {}

    public function handle(int $photoId): ContentActionResult
    {
        if ($photoId <= 0) {
            return ContentActionResult::silent();
        }

        try {
            $path = DB::transaction(function () use ($photoId): ?string {
                $path = DB::table('lookbook_photos')->where('id', $photoId)->lockForUpdate()->value('photo_path');
                if ($path !== null) {
                    DB::table('lookbook_photos')->where('id', $photoId)->delete();
                }
                return $path === null ? null : (string) $path;
            });
            if ($path === null) {
                return ContentActionResult::silent();
            }
            $this->images->delete($path);

            return ContentActionResult::success('Photo deleted successfully.');
        } catch (Throwable $e) {
            return ContentActionResult::failure('Delete failed: ' . $e->getMessage());
        }
    }
}
