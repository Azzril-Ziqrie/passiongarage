<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

/**
 * Simpan satu gambar produk ke public/assets/images/products/ (dulu uploadImage() di dashboard-product.php).
 * Tipe dicek dari isi file (finfo), nama file uniqid('product_', true) + ekstensi; tanpa resize.
 * Mengembalikan path relatif yang disimpan di database, mis. "assets/images/products/product_….jpg".
 */
final readonly class StoreProductImage
{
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

        $uploadDir = public_path(self::UPLOAD_BASE_PATH);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $filename = uniqid('product_', true) . '.' . self::ALLOWED_MIME[$mime];

        try {
            $file->move($uploadDir, $filename);
        } catch (FileException) {
            throw new RuntimeException('Failed to move uploaded image.');
        }

        return self::UPLOAD_BASE_PATH . $filename;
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
