<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use App\Support\MediaFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Slide hero aktif yang filenya ada, sesuai urutan dari admin. Daftar kosong = hero tidak ditampilkan.
 */
final readonly class FetchHeroSlides
{
    /** @return array<int, array<string, mixed>> */
    public function handle(): array
    {
        try {
            $slides = DB::table('hero_slides')
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        } catch (Throwable $e) {
            Log::error('[catalog] Hero slides query failed: '.$e->getMessage());

            return [];
        }

        return array_values(array_filter($slides, static fn (array $slide): bool => MediaFiles::exists((string) $slide['image'])));
    }
}
