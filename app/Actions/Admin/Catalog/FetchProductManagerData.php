<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Category;
use App\Support\CategoryTree;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\Size;
use App\Services\CurrencyService;
use Throwable;

/**
 * Data halaman Product Manager (GET admin/dashboard-product): pilihan kategori & ukuran, produk yang sedang
 * diedit (?edit=ID) beserta ukuran & gambar detailnya, dan 12 produk terbaru.
 */
final readonly class FetchProductManagerData
{
    private const RECENT_LIMIT = 12;

    public function __construct(
        private CurrencyService $currency,
    ) {}

    /**
     * @return array{
     *     categories: list<array<string, mixed>>,
     *     sizes: list<array<string, mixed>>,
     *     editProduct: array<string, mixed>|null,
     *     editProductSizes: list<array<string, mixed>>,
     *     editProductImages: list<array<string, mixed>>,
     *     recentProducts: list<array<string, mixed>>,
     *     error: string
     * }
     */
    public function handle(int $editProductId): array
    {
        $error = '';
        $editProduct = null;
        $editProductSizes = [];
        $editProductImages = [];

        if ($editProductId > 0) {
            try {
                $row = Product::query()->toBase()->where('id', $editProductId)->first();
                if ($row !== null) {
                    $editProduct = (array) $row;
                    $editProductSizes = $this->rows(
                        ProductSize::query()->toBase()
                            ->select(['size_id', 'color_name', 'color_hex', 'stock', 'is_active'])
                            ->where('product_id', $editProductId)
                            ->orderBy('size_id')
                            ->orderBy('id')
                            ->get(),
                    );
                    $editProductImages = $this->rows(
                        ProductImage::query()->toBase()
                            ->select(['id', 'image_path', 'color_name', 'sort_order'])
                            ->where('product_id', $editProductId)
                            ->orderBy('sort_order')
                            ->get(),
                    );
                } else {
                    $error = 'Product not found.';
                }
            } catch (Throwable $e) {
                $error = 'Failed to load product: ' . $e->getMessage();
                $editProduct = null;
            }
        }

        try {
            $recentProducts = $this->recentProducts();
        } catch (Throwable $e) {
            $recentProducts = [];
            if ($error === '') {
                $error = 'Unable to load recent products: ' . $e->getMessage();
            }
        }

        return [
            'categories' => CategoryTree::flatten($this->rows(
                Category::query()->toBase()
                    ->select(['id', 'parent_id', 'name', 'slug', 'has_size'])
                    ->orderByRaw("FIELD(slug, 'fashion', 'perfume', 'experimental-works')")
                    ->orderBy('name')
                    ->get(),
            )),
            'sizes' => $this->rows(
                Size::query()->toBase()
                    ->select(['id', 'name', 'sort_order'])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(),
            ),
            'editProduct' => $editProduct,
            'editProductSizes' => $editProductSizes,
            'editProductImages' => $editProductImages,
            'recentProducts' => $recentProducts,
            'error' => $error,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function recentProducts(): array
    {
        $rows = $this->rows(
            Product::query()->toBase()
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->select([
                    'products.id',
                    'products.name',
                    'products.slug',
                    'products.thumbnail',
                    'products.price_idr',
                    'products.price_usd',
                    'products.is_active',
                    'products.is_new',
                    'categories.name as category_name',
                ])
                ->orderByDesc('products.id')
                ->limit(self::RECENT_LIMIT)
                ->get(),
        );

        return array_map(
            fn (array $row): array => $row + [
                'price_label' => ddFormatMoney($this->currency->productBasePrice($row)),
            ],
            $rows,
        );
    }

    /**
     * @param iterable<object> $rows
     * @return list<array<string, mixed>>
     */
    private function rows(iterable $rows): array
    {
        $list = [];
        foreach ($rows as $row) {
            $list[] = (array) $row;
        }

        return $list;
    }
}
