<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

/**
 * Saran produk untuk halaman detail: kategori yang sama dulu, sisanya diisi produk lain.
 * Hanya produk yang masih ada stok; produk yang sedang dilihat tidak ikut.
 * Urutan diacak tapi stabil per produk (seed = id) supaya tidak berganti tiap refresh.
 * (dulu fetchRelatedProducts() di includes/catalog.php)
 */
final readonly class FetchRelatedProducts
{
    public const DEFAULT_LIMIT = 4;

    public function __construct(
        private FetchProducts $fetchProducts,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function handle(int $productId, string $categorySlug, int $limit = self::DEFAULT_LIMIT): array
    {
        $notCurrent = static fn (array $p): bool => (int) $p['id'] !== $productId;

        $related = [];
        if ($categorySlug !== '') {
            $related = array_values(array_filter($this->fetchProducts->handle('', $categorySlug), $notCurrent));
            mt_srand($productId);
            shuffle($related);
            $related = array_slice($related, 0, $limit);
        }

        if (count($related) < $limit) {
            $picked = array_map(static fn (array $p): int => (int) $p['id'], $related);
            $others = array_values(array_filter(
                $this->fetchProducts->handle('', ''),
                static fn (array $p): bool => (int) $p['id'] !== $productId && ! in_array((int) $p['id'], $picked, true)
            ));
            mt_srand($productId + 1);
            shuffle($others);
            $related = array_merge($related, array_slice($others, 0, $limit - count($related)));
        }

        return $related;
    }
}
