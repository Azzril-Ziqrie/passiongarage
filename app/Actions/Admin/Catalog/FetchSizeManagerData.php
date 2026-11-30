<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Product;
use App\Models\ProductSize;
use App\Models\Size;
use App\Support\Variants;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman Manage Sizes (GET admin/dashboard-size): daftar produk, master ukuran, produk terpilih beserta
 * stok per ukuran (hanya varian tanpa warna), ukuran yang ditampilkan untuk produk itu, dan ringkasan 100 baris.
 */
final readonly class FetchSizeManagerData
{
    /** Nama ukuran yang dianggap "satu ukuran" (kategori tanpa pilihan size). */
    private const ONE_SIZE_NAMES = ['one size', 'onesize', 'default'];

    private const OVERVIEW_LIMIT = 100;

    /**
     * @return array{
     *     products: list<array<string, mixed>>,
     *     selectedProduct: array<string, mixed>|null,
     *     productSizeMap: array<int, array{stock: int, is_active: int}>,
     *     visibleSizes: list<array<string, mixed>>,
     *     sizeOverview: list<array<string, mixed>>
     * }
     */
    public function handle(int $selectedProductId): array
    {
        $sizes = $this->rows(
            Size::query()->toBase()
                ->select(['id', 'name', 'sort_order'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        );

        $selectedProduct = null;
        $productSizeMap = [];
        if ($selectedProductId > 0) {
            $row = $this->productQuery()->where('p.id', $selectedProductId)->first();
            $selectedProduct = $row !== null ? (array) $row : null;
        }

        if ($selectedProduct !== null) {
            $variants = ProductSize::query()->toBase()
                ->select(['size_id', 'stock', 'is_active'])
                ->where('product_id', $selectedProductId)
                ->where('color_name', '')
                ->get();
            foreach ($variants as $variant) {
                $productSizeMap[(int) $variant->size_id] = [
                    'stock' => (int) $variant->stock,
                    'is_active' => (int) $variant->is_active,
                ];
            }
        }

        return [
            'products' => $this->rows($this->productQuery()->orderByDesc('p.id')->get()),
            'selectedProduct' => $selectedProduct,
            'productSizeMap' => $productSizeMap,
            'visibleSizes' => $this->visibleSizes($sizes, $selectedProduct),
            'sizeOverview' => $this->rows(
                DB::table('product_sizes as ps')
                    ->join('products as p', 'p.id', '=', 'ps.product_id')
                    ->join('sizes as s', 's.id', '=', 'ps.size_id')
                    ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                    ->selectRaw(
                        "p.id AS product_id, p.name AS product_name, p.slug,
                         COALESCE(c.slug, 'fashion') AS category_slug,
                         COALESCE(c.name, 'Fashion') AS category_name,
                         " . Variants::sizeLabelSql() . " AS size_name,
                         ps.stock, ps.is_active",
                    )
                    ->orderByDesc('p.id')
                    ->orderBy('s.sort_order')
                    ->orderBy('s.name')
                    ->limit(self::OVERVIEW_LIMIT)
                    ->get(),
            ),
        ];
    }

    private function productQuery(): Builder
    {
        return Product::query()->toBase()
            ->from('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw(
                "p.id, p.name, p.slug, p.thumbnail, p.is_active,
                 COALESCE(c.slug, 'fashion') AS category_slug,
                 COALESCE(c.name, 'Fashion') AS category_name,
                 c.has_size",
            );
    }

    /**
     * Kategori dengan has_size = 1 → semua ukuran kecuali "One Size"; selain itu hanya "One Size".
     * Kalau hasil saringan kosong, tampilkan semua ukuran.
     *
     * @param list<array<string, mixed>> $sizes
     * @param array<string, mixed>|null  $selectedProduct
     * @return list<array<string, mixed>>
     */
    private function visibleSizes(array $sizes, ?array $selectedProduct): array
    {
        if ($selectedProduct === null) {
            return $sizes;
        }

        // Produk tanpa kategori (has_size NULL dari LEFT JOIN) diperlakukan seperti kategori fashion.
        $hasMultipleSizes = $selectedProduct['has_size'] !== null
            ? (int) $selectedProduct['has_size'] === 1
            : strtolower(trim((string) ($selectedProduct['category_slug'] ?? 'fashion'))) === 'fashion';

        $visible = array_values(array_filter(
            $sizes,
            fn (array $size): bool => $this->isOneSize((string) $size['name']) !== $hasMultipleSizes,
        ));

        return $visible !== [] ? $visible : $sizes;
    }

    private function isOneSize(string $name): bool
    {
        return in_array(strtolower(trim($name)), self::ONE_SIZE_NAMES, true);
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
