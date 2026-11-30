<?php

declare(strict_types=1);

namespace App\Actions\Storefront;

use App\Models\LookbookPhoto;
use App\Models\LookbookYearTitle;
use Throwable;

/**
 * Foto lookbook aktif dikelompokkan per tahun (terbaru dulu), plus judul per tahun. (dulu lookbook.php)
 */
final readonly class FetchLookbookYearGroups
{
    /**
     * @return array<int, array{year: int, count: int, title: ?string, photos: array<int, array<string, mixed>>}>
     */
    public function handle(): array
    {
        try {
            $years = LookbookPhoto::query()
                ->selectRaw('year, COUNT(*) AS photo_count')
                ->where('is_active', 1)
                ->groupBy('year')
                ->orderByDesc('year')
                ->toBase()
                ->get();

            $titles = LookbookYearTitle::query()
                ->toBase()
                ->get(['year', 'title'])
                ->mapWithKeys(static fn (object $row): array => [(int) $row->year => $row->title])
                ->all();

            $groups = [];
            foreach ($years as $row) {
                $year = (int) $row->year;
                $photos = LookbookPhoto::query()
                    ->select(['id', 'year', 'photo_path', 'caption', 'sort_order'])
                    ->where('year', $year)
                    ->where('is_active', 1)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->toBase()
                    ->get()
                    ->map(static fn (object $photo): array => (array) $photo)
                    ->all();

                $groups[] = [
                    'year'   => $year,
                    'count'  => (int) $row->photo_count,
                    'title'  => $titles[$year] ?? null,
                    'photos' => $photos,
                ];
            }

            return $groups;
        } catch (Throwable) {
            return [];
        }
    }
}
