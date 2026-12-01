<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SaveProductPayload;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSize;
use App\Models\Size;
use App\Services\CurrencyService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Simpan produk dari Product Manager (dulu blok POST di admin/dashboard-product.php):
 * upload thumbnail / size chart / gambar detail, insert atau update produk, hapus gambar detail yang dicentang,
 * tambah gambar detail baru di akhir urutan, lalu ganti seluruh baris ukuran (product_sizes).
 * Kategori tanpa ukuran (has_size = 0): baris ukuran dari form diabaikan, disimpan satu baris "One Size".
 *
 * Mengembalikan id produk. Semua kegagalan dilempar sebagai CatalogActionException dengan pesan final.
 */
final readonly class SaveProduct
{
    /** Opsi warna per varian / per foto dinonaktifkan di form; kolomnya tetap diisi kosong. */
    private const NO_COLOR = '';

    public function __construct(
        private StoreProductImage $storeProductImage,
        private CurrencyService $currency,
    ) {}

    public function handle(SaveProductPayload $payload): int
    {
        try {
            $slugTaken = Product::query()
                ->where('slug', $payload->slug)
                ->where('id', '!=', $payload->productId)
                ->exists();
        } catch (Throwable $e) {
            throw $this->failure($e);
        }

        if ($slugTaken) {
            throw new CatalogActionException('Slug already exists. Please use a different slug.');
        }

        try {
            return $this->save($payload);
        } catch (Throwable $e) {
            throw $this->failure($e);
        }
    }

    private function save(SaveProductPayload $payload): int
    {
        $existing = null;
        if ($payload->isUpdate()) {
            $existing = Product::query()->toBase()
                ->select(['thumbnail', 'size_chart_image'])
                ->where('id', $payload->productId)
                ->first();
            if ($existing === null) {
                throw new RuntimeException('Product not found for update.');
            }
        }

        // Thumbnail wajib untuk produk baru; saat edit boleh kosong (tetap pakai yang lama).
        $thumbnailPath = null;
        if ($payload->thumbnail !== null) {
            $thumbnailPath = $this->storeProductImage->handle($payload->thumbnail);
        } elseif (!$payload->isUpdate()) {
            throw new RuntimeException('Thumbnail image is required.');
        }

        $sizeChartPath = $existing?->size_chart_image;
        if ($payload->sizeChart !== null) {
            $sizeChartPath = $this->storeProductImage->handle($payload->sizeChart);
        }

        $detailImagePaths = array_map(
            fn ($file): string => $this->storeProductImage->handle($file),
            $payload->detailImages,
        );

        return DB::transaction(function () use ($payload, $thumbnailPath, $sizeChartPath, $detailImagePaths): int {
            $productId = $this->writeProduct($payload, $thumbnailPath, $sizeChartPath);

            if ($payload->deleteImageIds !== []) {
                ProductImage::query()
                    ->whereIn('id', $payload->deleteImageIds)
                    ->where('product_id', $productId)
                    ->delete();
            }

            $this->appendDetailImages($productId, $detailImagePaths);
            $this->replaceVariants($productId, $this->variantsFor($payload));

            return $productId;
        });
    }

    private function writeProduct(SaveProductPayload $payload, ?string $thumbnailPath, ?string $sizeChartPath): int
    {
        $fields = [
            'category_id' => $payload->categoryId,
            'name' => $payload->name,
            'slug' => $payload->slug,
            'description' => $payload->description,
            'composition' => $payload->composition,
            'care' => $payload->care,
            'size_chart_image' => $sizeChartPath,
            // Kolom price_idr lama tetap diisi (turunan dari USD) supaya data lama konsisten.
            'price_idr' => $this->currency->convertToIdr($payload->priceUsd),
            'price_usd' => $payload->priceUsd,
            'weight_gram' => $payload->weightGram,
            'is_active' => $payload->isActive ? 1 : 0,
            'is_new' => $payload->isNew ? 1 : 0,
        ];

        if ($payload->isUpdate()) {
            if ($thumbnailPath !== null) {
                $fields['thumbnail'] = $thumbnailPath;
            }
            Product::query()->whereKey($payload->productId)->update($fields);

            return $payload->productId;
        }

        $fields['thumbnail'] = $thumbnailPath;

        return (int) Product::query()->insertGetId($fields);
    }

    /** @param list<string> $paths */
    private function appendDetailImages(int $productId, array $paths): void
    {
        if ($paths === []) {
            return;
        }

        $startOrder = (int) ProductImage::query()->where('product_id', $productId)->max('sort_order');

        foreach ($paths as $index => $path) {
            ProductImage::query()->insert([
                'product_id' => $productId,
                'image_path' => $path,
                'color_name' => self::NO_COLOR,
                'sort_order' => $startOrder + $index + 1,
            ]);
        }
    }

    /**
     * Baris ukuran yang disimpan. Kategori tanpa ukuran → satu baris "One Size" berisi stok dari one_size_stock.
     *
     * @return list<array{size_id: int, stock: int, is_active: bool}>
     */
    private function variantsFor(SaveProductPayload $payload): array
    {
        $hasSize = Category::query()->whereKey($payload->categoryId)->value('has_size');
        if ($hasSize === null || (int) $hasSize === 1) {
            return $payload->variants;
        }

        return [['size_id' => $this->oneSizeId(), 'stock' => $payload->oneSizeStock, 'is_active' => true]];
    }

    /** ID ukuran "One Size" di master sizes (dibuat kalau belum ada). */
    private function oneSizeId(): int
    {
        $id = (int) Size::query()
            ->whereRaw("LOWER(TRIM(name)) IN ('one size', 'onesize', 'default')")
            ->orderBy('id')
            ->value('id');

        return $id > 0 ? $id : (int) Size::query()->insertGetId(['name' => 'One Size', 'sort_order' => 99]);
    }

    /** @param list<array{size_id: int, stock: int, is_active: bool}> $variants */
    private function replaceVariants(int $productId, array $variants): void
    {
        ProductSize::query()->where('product_id', $productId)->delete();

        $seenVariants = [];
        foreach ($variants as $variant) {
            if ($variant['size_id'] <= 0 || $variant['stock'] < 0) {
                continue;
            }

            $variantKey = $variant['size_id'] . '|' . mb_strtolower(self::NO_COLOR);
            if (isset($seenVariants[$variantKey])) {
                throw new RuntimeException('Duplicate size/color row. Each size + color can only be listed once.');
            }
            $seenVariants[$variantKey] = true;

            ProductSize::query()->insert([
                'product_id' => $productId,
                'size_id' => $variant['size_id'],
                'color_name' => self::NO_COLOR,
                'color_hex' => null,
                'stock' => $variant['stock'],
                'is_active' => $variant['is_active'] ? 1 : 0,
            ]);
        }
    }

    private function failure(Throwable $e): CatalogActionException
    {
        return new CatalogActionException('Failed to save product: ' . $e->getMessage(), 0, $e);
    }
}
