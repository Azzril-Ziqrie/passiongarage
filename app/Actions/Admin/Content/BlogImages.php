<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Upload gambar artikel research/blog (gambar utama + galeri), dipakai CreateBlogArticle & UpdateBlogArticle.
 * File disimpan apa adanya di public/uploads/blogs/ (nama blog_<uniqid>.ext). (dulu blogUploadImage())
 */
final readonly class BlogImages
{
    public const UPLOAD_DIR = 'uploads/blogs/';
    private const PREFIX = 'blog_';

    public function __construct(
        private StoreOriginalImage $images,
    ) {}

    /** @throws RuntimeException */
    public function uploadMain(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }
        return $this->images->handle($file, self::UPLOAD_DIR, self::PREFIX, $this->messages('main image'));
    }

    /**
     * Gambar galeri baru ditambahkan di belakang galeri lama; satu file gagal dilewati saja.
     *
     * @param UploadedFile[] $files
     */
    public function appendGallery(int $blogId, array $files): void
    {
        foreach ($files as $file) {
            try {
                $path = $this->images->handle($file, self::UPLOAD_DIR, self::PREFIX, $this->messages('gallery image'));
                DB::table('blog_gallery')->insert(['blog_id' => $blogId, 'image_url' => $path]);
            } catch (RuntimeException $e) {
                // skip individual gallery failures
            }
        }
    }

    public function deleteFile(?string $path): void
    {
        $this->images->delete($path);
    }

    /** @return array{upload_failed: string, type: string, move: string} */
    private function messages(string $fieldName): array
    {
        return [
            'upload_failed' => ucfirst($fieldName) . ' upload failed (code :code).',
            'type'          => 'Only JPG, PNG, WEBP, and GIF files are allowed for ' . $fieldName . '.',
            'move'          => 'Failed to move uploaded ' . $fieldName . '.',
        ];
    }
}
