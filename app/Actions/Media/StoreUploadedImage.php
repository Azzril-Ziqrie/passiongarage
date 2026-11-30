<?php

declare(strict_types=1);

namespace App\Actions\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Simpan gambar upload admin dalam bentuk ringan. (dulu storeUploadedImage() + helper di includes/media_upload.php)
 *
 * - JPG/PNG/WEBP: diperkecil (lebar maks) lalu disimpan sebagai WEBP
 *   (kalau GD hosting tanpa WEBP: JPEG, atau PNG untuk PNG).
 * - GIF: disimpan apa adanya (animasi dipertahankan), dibatasi ukurannya.
 * - Kalau GD sama sekali tidak ada, file asli disimpan tanpa kompresi.
 *
 * Contoh: $path = $store->handle($request->file('image'), public_path('assets/images/home/'), 'assets/images/home/', 'hm_');
 */
final readonly class StoreUploadedImage
{
    public const WEBP_QUALITY = 76;

    public const GIF_MAX_BYTES = 8 * 1024 * 1024;

    public const DEFAULT_MAX_WIDTH = 2000;

    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    private const PNG_COMPRESSION = 8;

    private const JPEG_QUALITY = 80;

    private const EXIF_ROTATIONS = [3 => 180, 6 => -90, 8 => 90];

    private const ASPECT_TOLERANCE = 0.005;

    /**
     * @param  string  $dirAbs  folder tujuan (absolut, berakhiran /), mis. public_path('assets/images/hero/')
     * @param  string  $dirWeb  folder yang sama relatif terhadap public/ (berakhiran /)
     * @param  float|null  $aspect  kalau diisi (mis. 16/9) foto dipotong tengah ke rasio itu; GIF tidak dipotong
     * @return string|null path relatif untuk disimpan di DB, null kalau tidak ada file
     *
     * @throws RuntimeException kalau upload gagal / tipe tidak diizinkan
     */
    public function handle(?UploadedFile $file, string $dirAbs, string $dirWeb, string $prefix, int $maxWidth = self::DEFAULT_MAX_WIDTH, ?float $aspect = null): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file->getError() !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed (code '.$file->getError().').');
        }

        $mime = $this->mime($file->getPathname());
        if (! isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Only JPG, PNG, WEBP and GIF files are allowed.');
        }
        if (! is_dir($dirAbs) && ! @mkdir($dirAbs, 0775, true)) {
            throw new RuntimeException('Upload folder is not writable.');
        }

        $basename = uniqid($prefix, true);

        if ($mime === 'image/gif' && (int) $file->getSize() > self::GIF_MAX_BYTES) {
            throw new RuntimeException('GIF is too large (max 8 MB). Please compress it first.');
        }

        if ($mime !== 'image/gif' && function_exists('imagecreatefromstring')) {
            $saved = $this->saveResized($file->getPathname(), $mime, $dirAbs.$basename, $maxWidth, $aspect);
            if ($saved !== null) {
                return $dirWeb.$basename.'.'.$saved;
            }
        }

        $target = $basename.'.'.self::ALLOWED_MIME[$mime];
        try {
            $file->move($dirAbs, $target);
        } catch (\Throwable) {
            throw new RuntimeException('Failed to save uploaded image.');
        }

        return $dirWeb.$target;
    }

    /** (dulu uploadedFileMime()) */
    public function mime(string $tmpPath): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($finfo, $tmpPath);
        finfo_close($finfo);

        return $mime;
    }

    /** GD image dari file upload, dengan orientasi EXIF dikoreksi. (dulu loadGdImage()) */
    public function loadGdImage(string $path, string $mime): ?GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            return null;
        }
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            if (isset(self::EXIF_ROTATIONS[$orientation])) {
                $rotated = imagerotate($image, self::EXIF_ROTATIONS[$orientation], 0);
                if ($rotated) {
                    $image = $rotated;
                }
            }
        }

        return $image;
    }

    /** Potong bagian tengah gambar ke rasio lebar:tinggi tertentu (mis. 16/9). Gambar yang sudah pas dikembalikan apa adanya. */
    public function cropToAspect(GdImage $image, float $aspect): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        if (abs($width / $height - $aspect) < self::ASPECT_TOLERANCE) {
            return $image;
        }
        $cropWidth = (int) min($width, round($height * $aspect));
        $cropHeight = (int) min($height, round($width / $aspect));
        $cropped = imagecrop($image, [
            'x' => intdiv($width - $cropWidth, 2),
            'y' => intdiv($height - $cropHeight, 2),
            'width' => $cropWidth,
            'height' => $cropHeight,
        ]);

        return $cropped ?: $image;
    }

    public function resizeToWidth(GdImage $image, int $maxWidth): GdImage
    {
        $width = imagesx($image);
        if ($width <= $maxWidth) {
            return $image;
        }
        $height = (int) round(imagesy($image) * $maxWidth / $width);
        $resized = imagecreatetruecolor($maxWidth, $height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $height, $width, imagesy($image));

        return $resized;
    }

    /**
     * Perkecil lalu simpan: WEBP kalau GD mendukung, kalau tidak JPEG (PNG tetap PNG).
     *
     * @return string|null ekstensi file yang ditulis, null kalau gagal (pemanggil menyimpan file asli)
     */
    public function saveResized(string $tmpPath, string $mime, string $targetBase, int $maxWidth, ?float $aspect = null): ?string
    {
        $image = $this->loadGdImage($tmpPath, $mime);
        if (! $image) {
            return null;
        }
        if ($aspect !== null) {
            $image = $this->cropToAspect($image, $aspect);
        }
        $image = $this->resizeToWidth($image, $maxWidth);
        imagepalettetotruecolor($image);

        if (function_exists('imagewebp')) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $ok = imagewebp($image, $targetBase.'.webp', self::WEBP_QUALITY);
            $ext = 'webp';
        } elseif ($mime === 'image/png') {
            imagesavealpha($image, true);
            $ok = imagepng($image, $targetBase.'.png', self::PNG_COMPRESSION);
            $ext = 'png';
        } else {
            $ok = imagejpeg($image, $targetBase.'.jpg', self::JPEG_QUALITY);
            $ext = 'jpg';
        }
        imagedestroy($image);

        return $ok ? $ext : null;
    }
}
