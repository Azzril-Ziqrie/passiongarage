<?php

declare(strict_types=1);

namespace App\Actions\Catalog;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Slide hero aktif; kalau kosong satu slide fallback dengan $fallbackImage. (dulu fetchHeroSlides())
 */
final readonly class FetchHeroSlides
{
    /** @return array<int, array<string, mixed>> */
    public function handle(string $fallbackImage): array
    {
        $slides = [];
        try {
            $slides = DB::table('hero_slides')
                ->select(['id', 'title', 'subtitle', 'button_text', 'button_link', 'image'])
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (object $row): array => (array) $row)
                ->all();
        } catch (Throwable $e) {
            Log::error('[catalog] Hero slides query failed: '.$e->getMessage());
        }

        return $slides ?: [[
            'id' => 0, 'title' => null, 'subtitle' => null,
            'button_text' => null, 'button_link' => null,
            'image' => $fallbackImage,
        ]];
    }
}
