<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\BlogPayload;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ubah artikel research/blog. Gambar utama baru menggantikan (dan menghapus) yang lama;
 * gambar galeri baru ditambahkan. (dulu action update di admin/dashboard-blogs.php)
 */
final readonly class UpdateBlogArticle
{
    public function __construct(
        private BlogImages $uploads,
    ) {}

    public function handle(BlogPayload $payload): ContentActionResult
    {
        try {
            // sama dengan versi lama: gambar utama diunggah sebelum artikel dicek
            $mainImage = $this->uploads->uploadMain($payload->mainImage);

            if ($payload->id <= 0) {
                return ContentActionResult::failure('Invalid article ID.');
            }
            $row = DB::table('blogs')->where('id', $payload->id)->first();
            if ($row === null) {
                return ContentActionResult::failure('Article not found.');
            }

            $finalMain = $row->main_image;
            if ($mainImage !== null) {
                $this->uploads->deleteFile($row->main_image);
                $finalMain = $mainImage;
            }

            DB::table('blogs')->where('id', $payload->id)->update($payload->toArray() + ['main_image' => $finalMain]);
            $this->uploads->appendGallery($payload->id, $payload->gallery);

            return ContentActionResult::success('Blog article updated successfully.');
        } catch (Throwable $e) {
            return ContentActionResult::failure('Save failed: ' . $e->getMessage());
        }
    }
}
