<?php

declare(strict_types=1);

namespace App\Actions\HomeMedia;

use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Item aktif untuk satu penempatan homepage, urut sesuai sort_order. (dulu fetchHomeMedia() di includes/home_media.php)
 * Item yang filenya tidak ada di server (public/) dilewati (dan dicatat), supaya tidak tampil gambar rusak.
 */
final readonly class FetchHomeMedia
{
    /** @return array<int, array{id:int, media:string, title:?string, subtitle:?string, link:?string, width:?int, height:?int}> */
    public function handle(string $placement): array
    {
        try {
            $rows = DB::table('home_media')
                ->select(['id', 'media', 'title', 'subtitle', 'link', 'width', 'height'])
                ->where('is_active', 1)
                ->where('placement', $placement)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        } catch (Throwable $e) {
            Log::error('[home_media] query failed: '.$e->getMessage());

            return [];
        }

        return array_values(array_filter($rows, static function (array $row): bool {
            $exists = MediaFiles::exists((string) $row['media']);
            if (! $exists) {
                Log::warning('[home_media] file missing on server, skipped: '.$row['media']);
            }

            return $exists;
        }));
    }
}
