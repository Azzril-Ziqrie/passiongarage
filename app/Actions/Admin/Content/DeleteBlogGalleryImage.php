<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;

/** Hapus satu gambar galeri artikel. (dulu action delete_gallery di admin/dashboard-blogs.php) */
final readonly class DeleteBlogGalleryImage
{
    public function __construct(
        private StoreOriginalImage $images,
    ) {}

    public function handle(int $galleryId): ContentActionResult
    {
        if ($galleryId <= 0) {
            return ContentActionResult::silent();
        }
        $imageUrl = DB::table('blog_gallery')->where('id', $galleryId)->value('image_url');
        if ($imageUrl === null) {
            return ContentActionResult::silent();
        }
        DB::table('blog_gallery')->where('id', $galleryId)->delete();
        $this->images->delete((string) $imageUrl);

        return ContentActionResult::success('Gallery image deleted.');
    }
}
