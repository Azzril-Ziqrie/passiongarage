<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Models\Blog;
use App\Models\BlogGallery;

/**
 * Satu artikel Research (tabel blogs) + foto galerinya, atau null kalau tidak ada. (dulu research.php?id=…)
 */
final readonly class FetchResearchArticle
{
    /** @return array{article: array<string, mixed>, gallery: array<int, string>}|null */
    public function handle(int $id): ?array
    {
        $article = Blog::query()->whereKey($id)->toBase()->first();
        if ($article === null) {
            return null;
        }

        $gallery = BlogGallery::query()
            ->where('blog_id', $id)
            ->orderBy('id')
            ->pluck('image_url')
            ->map(static fn (mixed $url): string => (string) $url)
            ->all();

        return ['article' => (array) $article, 'gallery' => $gallery];
    }
}
