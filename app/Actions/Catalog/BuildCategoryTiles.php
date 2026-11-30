<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

/**
 * Tile "Shop All" + satu tile per kategori yang punya produk; gambar = foto produk pertama di kategori itu.
 * (dulu buildCategoryTiles() di includes/home_data.php). Link tanpa .php: /shop dan /?category=…#products.
 */
final readonly class BuildCategoryTiles
{
    /**
     * @param  array<int, array<string, mixed>>  $products  hasil FetchProducts
     * @return array<int, array{label: string, href: string, image: string}>
     */
    public function handle(array $products): array
    {
        if (! $products) {
            return [];
        }
        $tiles = [['label' => 'Shop All', 'href' => url('shop'), 'image' => (string) $products[0]['thumbnail']]];
        $seen = [];
        foreach ($products as $product) {
            $slug = (string) ($product['category_slug'] ?? '');
            if ($slug === '' || isset($seen[$slug])) {
                continue;
            }
            $seen[$slug] = true;
            $tiles[] = [
                'label' => sentenceCase((string) $product['category_name']),
                'href' => url('/?category='.urlencode($slug)).'#products',
                'image' => (string) $product['thumbnail'],
            ];
        }

        return $tiles;
    }
}
