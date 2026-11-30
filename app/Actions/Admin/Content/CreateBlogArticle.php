<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\BlogPayload;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Artikel research/blog baru + gambar utama + galeri. (dulu action create di admin/dashboard-blogs.php) */
final readonly class CreateBlogArticle
{
    public function __construct(
        private BlogImages $uploads,
    ) {}

    public function handle(BlogPayload $payload): ContentActionResult
    {
        try {
            $mainImage = $this->uploads->uploadMain($payload->mainImage);
            $newId = (int) DB::table('blogs')->insertGetId($payload->toArray() + [
                'main_image' => $mainImage,
                'created_at' => DB::raw('NOW()'),
            ]);
            $this->uploads->appendGallery($newId, $payload->gallery);

            return ContentActionResult::success('Blog article created successfully.');
        } catch (Throwable $e) {
            return ContentActionResult::failure('Save failed: ' . $e->getMessage());
        }
    }
}
