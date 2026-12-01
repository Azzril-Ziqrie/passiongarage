<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Http\Payloads\Admin\Catalog\SaveProductPayload;
use Illuminate\Http\UploadedFile;

/** POST /admin/dashboard-product — buat produk baru, atau perbarui bila product_id > 0. */
final class SaveProductRequest extends CatalogFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer'],
            'name' => ['nullable', 'string'],
            'slug' => ['nullable', 'string'],
            'category_id' => ['nullable'],
            'description' => ['nullable', 'string'],
            'composition' => ['nullable', 'string'],
            'care' => ['nullable', 'string'],
            'price_usd' => ['nullable'],
            'weight_gram' => ['nullable'],
            'size_id' => ['nullable', 'array'],
            'stock' => ['nullable', 'array'],
            'is_active' => ['nullable', 'array'],
            'one_size_stock' => ['nullable', 'integer'],
            'delete_images' => ['nullable', 'array'],
        ];
    }

    protected function checks(): array
    {
        return [
            fn (): ?string => $this->text('name') === '' || $this->text('slug') === ''
                ? 'Product name and slug are required.'
                : null,
            fn (): ?string => (int) $this->input('category_id', 0) <= 0
                ? 'Please choose a product category.'
                : null,
            fn (): ?string => (float) $this->input('price_usd', 0) <= 0
                ? 'Price USD must be greater than 0.'
                : null,
            fn (): ?string => (int) $this->input('weight_gram', 0) <= 0
                ? 'Weight (gram) must be greater than 0.'
                : null,
        ];
    }

    public function payload(): SaveProductPayload
    {
        return new SaveProductPayload(
            productId: (int) $this->input('product_id', 0),
            name: $this->text('name'),
            slug: $this->text('slug'),
            categoryId: (int) $this->input('category_id', 0),
            description: $this->text('description'),
            composition: $this->text('composition'),
            care: $this->text('care'),
            priceUsd: (float) $this->input('price_usd', 0),
            weightGram: (int) $this->input('weight_gram', 0),
            isActive: $this->has('product_is_active'),
            isNew: $this->has('is_new'),
            thumbnail: $this->singleFile('thumbnail_file'),
            sizeChart: $this->singleFile('size_chart_file'),
            detailImages: $this->detailImages(),
            deleteImageIds: array_values(array_map(
                static fn (mixed $id): int => (int) $id,
                (array) $this->input('delete_images', []),
            )),
            variants: $this->variants(),
            oneSizeStock: max(0, (int) $this->input('one_size_stock', 0)),
        );
    }

    private function text(string $key): string
    {
        return trim((string) $this->input($key, ''));
    }

    private function singleFile(string $key): ?UploadedFile
    {
        $file = $this->file($key);

        return $file instanceof UploadedFile ? $file : null;
    }

    /** @return list<UploadedFile> */
    private function detailImages(): array
    {
        $files = $this->file('detail_images', []);

        return array_values(array_filter(
            is_array($files) ? $files : [$files],
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }

    /**
     * Baris ukuran dari size_id[] / stock[] / is_active[].
     * Setiap baris mengirim tepat satu is_active[] bernilai '0' atau '1' (input hidden yang diisi checkbox),
     * jadi indeks is_active[] selalu sejajar dengan size_id[]. Versi lama hanya mengirim checkbox yang
     * dicentang, sehingga status aktif bisa bergeser ke baris lain.
     *
     * @return list<array{size_id: int, stock: int, is_active: bool}>
     */
    private function variants(): array
    {
        $sizeIds = (array) $this->input('size_id', []);
        $stocks = (array) $this->input('stock', []);
        $actives = (array) $this->input('is_active', []);

        $rows = [];
        foreach ($sizeIds as $index => $sizeId) {
            $rows[] = [
                'size_id' => (int) $sizeId,
                'stock' => (int) ($stocks[$index] ?? 0),
                'is_active' => (string) ($actives[$index] ?? '0') === '1',
            ];
        }

        return $rows;
    }
}
