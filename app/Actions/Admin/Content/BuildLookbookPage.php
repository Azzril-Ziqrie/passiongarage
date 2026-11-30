<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use Illuminate\Support\Facades\DB;

/** Data halaman /admin/lookbook: foto (opsional ?year=), ringkasan per tahun, judul tahun. */
final readonly class BuildLookbookPage
{
    /**
     * @return array{photos: array<int, array<string, mixed>>, yearSummary: array<int, array<string, mixed>>, yearTitles: array<int, ?string>, currentYear: int}
     */
    public function handle(int $filterYear): array
    {
        $query = DB::table('lookbook_photos')->select(['id', 'year', 'photo_path', 'sort_order', 'is_active', 'created_at']);
        if ($filterYear > 0) {
            $query->where('year', $filterYear)->orderBy('sort_order')->orderBy('id');
        } else {
            $query->orderByDesc('year')->orderBy('sort_order')->orderBy('id');
        }

        $yearTitles = [];
        foreach (DB::table('lookbook_year_titles')->select(['year', 'title'])->get() as $row) {
            $yearTitles[(int) $row->year] = $row->title;
        }

        return [
            'photos'      => $this->rows($query->get()->all()),
            'yearSummary' => $this->rows(DB::select('SELECT year, COUNT(*) AS cnt FROM lookbook_photos GROUP BY year ORDER BY year DESC')),
            'yearTitles'  => $yearTitles,
            'currentYear' => (int) date('Y'),
        ];
    }

    /**
     * @param object[] $rows
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $rows): array
    {
        return array_map(static fn (object $row): array => (array) $row, $rows);
    }
}
