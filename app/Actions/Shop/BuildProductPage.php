<?php

declare(strict_types=1);

namespace App\Actions\Shop;

use App\Actions\Catalog\FetchRelatedProducts;
use App\Services\CurrencyService;
use App\Support\Brand;
use App\Support\Pricing;
use App\Support\Variants;
use Illuminate\Support\Facades\DB;

/**
 * Data halaman detail produk (dulu bagian PHP di atas product.php): galeri per warna, varian
 * (ukuran + warna, tiap baris product_sizes punya stok sendiri), harga/diskon, meta SEO,
 * JSON-LD Product, dan produk terkait.
 */
final readonly class BuildProductPage
{
    public const PLACEHOLDER_IMAGE = 'assets/images/placeholder.png';
    public const META_DESCRIPTION_MAX = 160;
    public const META_DESCRIPTION_CUT = 157;
    public const RELATED_LIMIT = 4;

    public function __construct(
        private Pricing $pricing,
        private CurrencyService $currency,
        private FetchRelatedProducts $fetchRelatedProducts,
    ) {}

    /** @return array<string, mixed>|null null = produk tidak ada / tidak aktif (404) */
    public function handle(string $slug): ?array
    {
        $row = DB::table('products as p')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.slug', $slug)
            ->where('p.is_active', 1)
            ->first([
                'p.id', 'p.category_id', 'p.name', 'p.slug', 'p.description', 'p.composition', 'p.care',
                'p.thumbnail', 'p.size_chart_image', 'p.price_idr', 'p.price_usd',
                'p.discount_percent', 'p.discount_start_at', 'p.discount_end_at', 'p.is_discount_active', 'p.is_active',
                'c.name as category_name', 'c.slug as category_slug', 'c.has_size as category_has_size',
                // Kolom opsional versi lama (color, compare_price_*) tidak ada di skema: product.php memakai NULL.
                DB::raw('NULL AS color'),
                DB::raw('NULL AS compare_price_idr'),
                DB::raw('NULL AS compare_price_usd'),
            ]);

        if ($row === null) {
            return null;
        }
        $product = (array) $row;

        $categoryName = $product['category_name'] ?: 'Product';
        $hasSizeSelector = (int) $product['category_has_size'] === 1;

        [$galleryItems, $galleryImages] = $this->gallery($product);

        $productSizes = $this->variants((int) $product['id']);
        $availableSizes = array_values(array_filter(
            $productSizes,
            static fn (array $s): bool => (int) $s['is_active'] === 1 && (int) $s['stock'] > 0
        ));
        $isSoldOut = count($availableSizes) === 0;

        // Produk yang hanya punya "One Size": jangan tampilkan pilihan/nama ukuran ke pembeli.
        $isOneSizeName = static fn (mixed $n): bool => in_array(strtolower(trim((string) $n)), ['one size', 'onesize', 'default'], true);
        $isOneSizeOnly = $productSizes !== []
            && count(array_filter($productSizes, static fn (array $s): bool => !$isOneSizeName($s['name']))) === 0;
        if ($isOneSizeOnly) {
            $hasSizeSelector = false;
        }

        $colors = $this->colors($productSizes);
        $hasColorChoices = count($colors) > 0;

        $selectedColor = '';
        foreach ($colors as $color) {
            if ($color['available']) {
                $selectedColor = $color['name'];
                break;
            }
        }
        $selectedVariant = null;
        foreach ($availableSizes as $variant) {
            if (!$hasColorChoices || strcasecmp(trim((string) $variant['color_name']), $selectedColor) === 0) {
                $selectedVariant = $variant;
                break;
            }
        }
        if ($selectedVariant === null && !$isSoldOut) {
            $selectedVariant = $availableSizes[0];
        }

        $selectedSize = ($selectedVariant !== null && !$isOneSizeName($selectedVariant['name'])) ? $selectedVariant['name'] : '';
        $selectedProductSizeId = $selectedVariant !== null ? (int) $selectedVariant['product_size_id'] : null;
        $variantData = array_map(static fn (array $v): array => [
            'id'    => (int) $v['product_size_id'],
            'size'  => $isOneSizeName($v['name']) ? '' : (string) $v['name'],
            'color' => trim((string) ($v['color_name'] ?? '')),
            'stock' => (int) $v['stock'],
        ], $availableSizes);

        $relatedProducts = $this->fetchRelatedProducts->handle(
            (int) $product['id'],
            (string) ($product['category_slug'] ?? ''),
            self::RELATED_LIMIT,
        );

        $originalPrice = $this->currency->productBasePrice($product);
        $basePrice = $this->pricing->finalPrice($product);
        $comparePrice = $this->pricing->comparePrice($product);

        $isFlashSaleActive = $this->pricing->isDiscountActive($product);
        $hasDiscount = $isFlashSaleActive || ($comparePrice > 0 && $comparePrice > $basePrice);
        $comparePriceToShow = $isFlashSaleActive ? $originalPrice : $comparePrice;

        $displayPrice = $this->currency->formatDisplay($basePrice);
        $displayComparePrice = $hasDiscount ? $this->currency->formatDisplay($comparePriceToShow) : null;

        $hasColor = !$hasColorChoices && trim((string) ($product['color'] ?? '')) !== '';
        $metaDescription = $this->metaDescription((string) $product['description']);
        $metaImage = !empty($product['thumbnail']) ? (string) $product['thumbnail'] : $galleryImages[0];
        $seoDescription = $metaDescription !== '' ? $metaDescription : (Brand::NAME . ' — ' . $product['name']);

        $productUrl = Brand::URL . '/product?slug=' . rawurlencode((string) $product['slug']);
        $productLd = $this->structuredData(
            $product, $seoDescription, $galleryImages, $categoryName, $productUrl, $basePrice, $isSoldOut, $hasColor,
        );

        return [
            'product'               => $product,
            'hasSizeSelector'       => $hasSizeSelector,
            'galleryItems'          => $galleryItems,
            'availableSizes'        => $availableSizes,
            'isSoldOut'             => $isSoldOut,
            'colors'                => $colors,
            'hasColorChoices'       => $hasColorChoices,
            'selectedColor'         => $selectedColor,
            'selectedVariant'       => $selectedVariant,
            'selectedSize'          => $selectedSize,
            'selectedProductSizeId' => $selectedProductSizeId,
            'variantData'           => $variantData,
            'relatedProducts'       => $relatedProducts,
            'basePrice'             => $basePrice,
            'hasDiscount'           => $hasDiscount,
            'displayPrice'          => $displayPrice,
            'displayComparePrice'   => $displayComparePrice,
            'hasColor'              => $hasColor,
            'seoDescription'        => $seoDescription,
            'metaImage'             => $metaImage,
            'productUrl'            => $productUrl,
            'productLd'             => $productLd,
            'slides'                => $this->slides($galleryItems, $selectedColor),
        ];
    }

    /**
     * Foto utama + foto detail; tiap foto punya warna ('' = umum).
     *
     * @param array<string, mixed> $product
     * @return array{0: array<int, array{path: string, color: string}>, 1: array<int, string>}
     */
    private function gallery(array $product): array
    {
        $detailRows = DB::table('product_images')
            ->where('product_id', $product['id'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['image_path', 'color_name']);

        $galleryItems = [];
        $galleryImages = [];
        if (!empty($product['thumbnail'])) {
            $galleryItems[] = ['path' => (string) $product['thumbnail'], 'color' => ''];
            $galleryImages[] = (string) $product['thumbnail'];
        }
        foreach ($detailRows as $row) {
            $path = (string) $row->image_path;
            if ($path === '' || in_array($path, $galleryImages, true)) {
                continue;
            }
            $galleryItems[] = ['path' => $path, 'color' => trim((string) $row->color_name)];
            $galleryImages[] = $path;
        }
        if ($galleryImages === []) {
            $galleryImages[] = self::PLACEHOLDER_IMAGE;
            $galleryItems[] = ['path' => self::PLACEHOLDER_IMAGE, 'color' => ''];
        }

        return [$galleryItems, $galleryImages];
    }

    /**
     * Semua varian produk, urut sort_order ukuran dulu (S/M sebelum L/XL), lalu natural (1, 2, 10).
     *
     * @return array<int, array<string, mixed>>
     */
    private function variants(int $productId): array
    {
        $rows = DB::table('product_sizes as ps')
            ->join('sizes as s', 's.id', '=', 'ps.size_id')
            ->where('ps.product_id', $productId)
            ->orderBy('s.sort_order')
            ->orderBy('s.name')
            ->orderBy('ps.id')
            ->get(['ps.id as product_size_id', 's.name', 's.sort_order', 'ps.color_name', 'ps.color_hex', 'ps.stock', 'ps.is_active'])
            ->map(static fn (object $row): array => (array) $row)
            ->all();

        usort($rows, static function (array $a, array $b): int {
            $orderCmp = ((int) ($a['sort_order'] ?? 0)) <=> ((int) ($b['sort_order'] ?? 0));
            if ($orderCmp !== 0) {
                return $orderCmp;
            }
            return strnatcasecmp((string) $a['name'], (string) $b['name']);
        });

        return $rows;
    }

    /**
     * Pilihan warna dari varian aktif: ['name','hex','available'] (available = ada varian warna itu yang ber-stok).
     *
     * @param array<int, array<string, mixed>> $productSizes
     * @return array<int, array{name: string, hex: ?string, available: bool}>
     */
    private function colors(array $productSizes): array
    {
        $colors = [];
        foreach ($productSizes as $row) {
            $name = trim((string) ($row['color_name'] ?? ''));
            if ($name === '' || (int) $row['is_active'] !== 1) {
                continue;
            }
            $key = mb_strtolower($name);
            if (!isset($colors[$key])) {
                $colors[$key] = ['name' => $name, 'hex' => Variants::normalizeHex((string) ($row['color_hex'] ?? '')), 'available' => false];
            }
            if ((int) $row['stock'] > 0) {
                $colors[$key]['available'] = true;
            }
        }
        return array_values($colors);
    }

    /**
     * Slide galeri yang siap dirender: foto sesuai warna terpilih; kalau warna itu tidak punya
     * foto sendiri, pakai foto umum. Foto pertama yang tampil dimuat eager.
     *
     * @param array<int, array{path: string, color: string}> $galleryItems
     * @return array<int, array{path: string, color: string, show: bool, eager: bool}>
     */
    private function slides(array $galleryItems, string $selectedColor): array
    {
        $selColorKey = mb_strtolower($selectedColor);
        $colorHasOwn = false;
        foreach ($galleryItems as $item) {
            if ($selColorKey !== '' && mb_strtolower($item['color']) === $selColorKey) {
                $colorHasOwn = true;
                break;
            }
        }

        $slides = [];
        $firstShown = true;
        foreach ($galleryItems as $item) {
            $itemColor = mb_strtolower($item['color']);
            $show = match (true) {
                $selColorKey === '' => true,
                $colorHasOwn        => $itemColor === $selColorKey,
                default             => $itemColor === '',
            };
            $eager = $show && $firstShown;
            if ($show) {
                $firstShown = false;
            }
            $slides[] = $item + ['show' => $show, 'eager' => $eager];
        }
        return $slides;
    }

    private function metaDescription(string $description): string
    {
        $text = trim((string) preg_replace('/\s+/', ' ', $description));
        if ($text === '' || mb_strlen($text) <= self::META_DESCRIPTION_MAX) {
            return $text;
        }
        return mb_substr($text, 0, self::META_DESCRIPTION_CUT) . '…';
    }

    /**
     * JSON-LD schema.org Product untuk mesin pencari.
     *
     * @param array<string, mixed> $product
     * @param array<int, string> $galleryImages
     * @return array<string, mixed>
     */
    private function structuredData(
        array $product,
        string $description,
        array $galleryImages,
        string $categoryName,
        string $productUrl,
        float $basePrice,
        bool $isSoldOut,
        bool $hasColor,
    ): array {
        $absImage = static fn (string $path): string => preg_match('#^https?://#', $path) === 1
            ? $path
            : Brand::URL . '/' . ltrim($path, '/');

        $productLd = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $product['name'],
            'description' => $description,
            'image'       => array_map($absImage, $galleryImages),
            'sku'         => (string) $product['slug'],
            'brand'       => ['@type' => 'Brand', 'name' => Brand::NAME],
            'category'    => $categoryName,
            'offers'      => [
                '@type'         => 'Offer',
                'url'           => $productUrl,
                'priceCurrency' => 'USD',
                'price'         => number_format($basePrice, 2, '.', ''),
                'availability'  => $isSoldOut ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];
        if ($hasColor) {
            $productLd['color'] = (string) $product['color'];
        }
        return $productLd;
    }
}
