<?php

declare(strict_types=1);

namespace App\Http\Payloads\Admin\Catalog;

use Illuminate\Http\UploadedFile;

final readonly class SaveProductPayload
{
    /**
     * @param list<UploadedFile> $detailImages   Gambar detail baru (ditambahkan setelah yang lama)
     * @param list<int>          $deleteImageIds product_images.id yang dicentang "Delete"
     * @param list<array{size_id: int, stock: int, is_active: bool}> $variants Baris ukuran sesuai urutan form
     * @param int $oneSizeStock Stok untuk kategori tanpa ukuran (disimpan sebagai satu baris "One Size")
     */
    public function __construct(
        public int $productId,
        public string $name,
        public string $slug,
        public int $categoryId,
        public string $description,
        public string $composition,
        public string $care,
        public float $priceUsd,
        public int $weightGram,
        public bool $isActive,
        public bool $isNew,
        public ?UploadedFile $thumbnail,
        public ?UploadedFile $sizeChart,
        public array $detailImages,
        public array $deleteImageIds,
        public array $variants,
        public int $oneSizeStock = 0,
    ) {}

    public function isUpdate(): bool
    {
        return $this->productId > 0;
    }
}
