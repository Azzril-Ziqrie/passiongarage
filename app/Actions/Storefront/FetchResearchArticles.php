<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Models\Blog;

/**
 * Daftar artikel Research, terbaru dulu. (dulu research.php tanpa ?id)
 */
final readonly class FetchResearchArticles
{
    /** @return array<int, array<string, mixed>> */
    public function handle(): array
    {
        return Blog::query()
            ->select(['id', 'title', 'subtitle', 'author', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->toBase()
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }
}
