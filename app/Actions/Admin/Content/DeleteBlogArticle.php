<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;
use Throwable;

/** Hapus artikel beserta semua gambar galeri & gambar utamanya. (dulu action delete di admin/dashboard-blogs.php) */
final readonly class DeleteBlogArticle
{
    public function __construct(
        private StoreOriginalImage $images,
    ) {}

    public function handle(int $id): ContentActionResult
    {
        if ($id <= 0) {
            return ContentActionResult::silent();
        }

        try {
            $mainImage = DB::transaction(function () use ($id): ?string {
                $row = DB::table('blogs')->where('id', $id)->lockForUpdate()->first();

                $gallery = DB::table('blog_gallery')->where('blog_id', $id)->pluck('image_url');
                foreach ($gallery as $imageUrl) {
                    $this->images->delete((string) $imageUrl);
                }
                DB::table('blog_gallery')->where('blog_id', $id)->delete();
                DB::table('blogs')->where('id', $id)->delete();

                return $row?->main_image;
            });
            $this->images->delete($mainImage);

            return ContentActionResult::success('Article deleted successfully.');
        } catch (Throwable $e) {
            return ContentActionResult::failure('Delete failed: ' . $e->getMessage());
        }
    }
}
