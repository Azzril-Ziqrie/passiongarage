<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\LookbookUploadPayload;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Upload banyak foto ke satu tahun lookbook (urutan di belakang foto yang sudah ada) dan simpan judul tahunnya.
 * File disimpan apa adanya di public/assets/images/lookbook/ (nama lookbook_<uniqid>.ext).
 * (dulu uploadLookbookImage() + action upload di admin/lookbook.php)
 */
final readonly class UploadLookbookPhotos
{
    public const UPLOAD_DIR = 'assets/images/lookbook/';
    private const PREFIX = 'lookbook_';
    private const MESSAGES = [
        'upload_failed' => 'Image upload failed.',
        'type'          => 'Only JPG, PNG, WEBP, and GIF files are allowed.',
        'move'          => 'Failed to move uploaded image.',
    ];

    public function __construct(
        private StoreOriginalImage $images,
        private SaveLookbookYearTitle $yearTitles,
    ) {}

    public function handle(LookbookUploadPayload $payload): ContentActionResult
    {
        try {
            $uploaded = DB::transaction(function () use ($payload): int {
                $nextSort = (int) DB::table('lookbook_photos')->max('sort_order') + 1;
                $uploaded = 0;

                foreach ($payload->photos as $file) {
                    try {
                        $path = $this->images->handle($file, self::UPLOAD_DIR, self::PREFIX, self::MESSAGES);
                    } catch (RuntimeException $fileError) {
                        continue; // file ini dilewati
                    }
                    DB::table('lookbook_photos')->insert([
                        'year'       => $payload->year,
                        'photo_path' => $path,
                        'caption'    => null,
                        'sort_order' => $nextSort++,
                        'is_active'  => 1,
                    ]);
                    $uploaded++;
                }

                // Judul tahun berlaku untuk seluruh tahun, bukan per foto.
                $this->yearTitles->save($payload->year, $payload->yearTitle);

                return $uploaded;
            });

            return ContentActionResult::success(
                $uploaded > 0 ? "{$uploaded} photo(s) uploaded to year {$payload->year}." : 'Upload failed.'
            );
        } catch (Throwable $e) {
            return ContentActionResult::failure('Upload failed: ' . $e->getMessage());
        }
    }
}
