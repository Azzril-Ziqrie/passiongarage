<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Catalog\FetchCategories;
use App\Actions\Catalog\FetchProducts;
use App\Support\Pricing;

/**
 * Data halaman Shop (dulu bagian atas shop.php): produk terfilter & terurut (termasuk yang habis,
 * diberi label "Sold out"), daftar kategori, serta gambar & jumlah per kategori untuk dropdown
 * yang dihitung dari seluruh katalog (bukan hasil filter).
 */
final readonly class BuildShopPage
{
    public const SORT_FEATURED = 'featured';

    /** Pilihan urutan → label (dulu konstanta SHOP_SORTS). */
    public const SORTS = [
        'featured'   => 'Featured',
        'newest'     => 'Newest',
        'price_asc'  => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    public function __construct(
        private FetchCategories $fetchCategories,
        private FetchProducts $fetchProducts,
        private Pricing $pricing,
    ) {}

    /** @return array<string, mixed> data untuk view shop.index */
    public function handle(string $search, string $category, string $sort): array
    {
        if (!isset(self::SORTS[$sort])) {
            $sort = self::SORT_FEATURED;
        }
        $isFiltered = $search !== '' || $category !== '';
        $current = ['search' => $search, 'category' => $category, 'sort' => $sort];

        $categories = $this->fetchCategories->handle();
        $products = $this->sortProducts($this->fetchProducts->handle($search, $category, false), $sort);

        $catalog = $isFiltered ? $this->fetchProducts->handle('', '', false) : $products;
        $catalog = $this->sortProducts($catalog, self::SORT_FEATURED);

        // slug => daftar slug dirinya + semua induknya, supaya section ikut menghitung produk di bawahnya
        $lineage = [];
        $stack = [];
        foreach ($categories as $cat) {
            $stack = array_slice($stack, 0, $cat['depth']);
            $stack[] = (string) $cat['slug'];
            $lineage[(string) $cat['slug']] = $stack;
        }

        $categoryThumb = [];
        $categoryCount = [];
        foreach ($catalog as $item) {
            $own = (string) ($item['category_slug'] ?? '');
            $slugs = $lineage[$own] ?? [$own];
            if (!empty($item['is_new'])) {
                $slugs[] = FetchProducts::NEW_CATEGORY_SLUG; // kategori "new" memuat semua produk bertanda baru
            }
            foreach (array_unique(array_filter($slugs, 'strlen')) as $slug) {
                $categoryCount[$slug] = ($categoryCount[$slug] ?? 0) + 1;
                $categoryThumb[$slug] ??= (string) $item['thumbnail'];
            }
        }
        $allThumb = $catalog !== [] ? (string) $catalog[0]['thumbnail'] : '';

        $categoryLabel = '';
        foreach ($categories as $cat) {
            if ($category !== '' && $category === (string) $cat['slug']) {
                $categoryLabel = (string) $cat['name'];
            }
        }

        return [
            'search'        => $search,
            'category'      => $category,
            'sort'          => $sort,
            'sorts'         => self::SORTS,
            'isFiltered'    => $isFiltered,
            'current'       => $current,
            'categories'    => $categories,
            'products'      => $products,
            'catalog'       => $catalog,
            'categoryThumb' => $categoryThumb,
            'categoryCount' => $categoryCount,
            'allThumb'      => $allThumb,
            'categoryLabel' => $categoryLabel,
        ];
    }

    /**
     * URL halaman shop dengan filter aktif; $override menimpa/menghapus parameter (null = hapus).
     * Dulu shopUrl() di shop.php.
     *
     * @param array<string, string> $current
     * @param array<string, string|null> $override
     */
    public static function shopUrl(array $current, array $override = []): string
    {
        $params = array_filter(
            array_merge($current, $override),
            static fn (?string $value): bool => $value !== null && $value !== '' && $value !== self::SORT_FEATURED
        );
        return url('shop') . ($params !== [] ? '?' . http_build_query($params) : '');
    }

    /**
     * Urutkan produk menurut pilihan sort; "featured" mempertahankan urutan dari katalog.
     *
     * @param array<int, array<string, mixed>> $products
     * @return array<int, array<string, mixed>>
     */
    private function sortProducts(array $products, string $sort): array
    {
        $finalPrice = fn (array $product): float => (float) $this->pricing->priceView($product)['final'];

        match ($sort) {
            'newest'     => usort($products, static fn (array $a, array $b): int => (int) $b['id'] <=> (int) $a['id']),
            'price_asc'  => usort($products, static fn (array $a, array $b): int => $finalPrice($a) <=> $finalPrice($b)),
            'price_desc' => usort($products, static fn (array $a, array $b): int => $finalPrice($b) <=> $finalPrice($a)),
            default      => null,
        };

        return $products;
    }
}
