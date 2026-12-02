<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Actions\Media\StoreUploadedImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Simpan satu gambar produk ke public/assets/images/products/ (dulu uploadImage() di dashboard-product.php).
 * Tipe dicek dari isi file (finfo), nama file uniqid('product_', true); diperkecil (lebar maks 2000px) dan jadi WEBP via StoreUploadedImage (GIF apa adanya).
 * Mengembalikan path relatif yang disimpan di database, mis. "assets/images/products/product_….jpg".
 */
final readonly class StoreProductImage
{
    public function __construct(private StoreUploadedImage $storeImage)
    {
    }

    public const UPLOAD_BASE_PATH = 'assets/images/products/';

    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    public function handle(UploadedFile $file): string
    {
        if (!$file->isValid()) {
            throw new RuntimeException('Image upload failed.');
        }

        $mime = $this->detectMime($file->getPathname());
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Only JPG, PNG, WEBP, and GIF files are allowed.');
        }

        try {
            return (string) $this->storeImage->handle($file, public_path(self::UPLOAD_BASE_PATH), self::UPLOAD_BASE_PATH, 'product_');
        } catch (\Throwable) {
            throw new RuntimeException('Failed to move uploaded image.');
        }
    }

    private function detectMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            return '';
        }
        $mime = finfo_file($finfo, $path);
        finfo_close($finfo);

        return is_string($mime) ? $mime : '';
    }
}
