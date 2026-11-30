<?php

declare(strict_types=1);

namespace App\Actions\Admin\Content;

use App\Http\Payloads\Admin\Content\LookbookYearTitlePayload;
use Illuminate\Support\Facades\DB;

/**
 * Judul satu tahun lookbook (bukan per foto). Judul kosong disimpan NULL.
 * (dulu saveYearTitle() + action save_year_title di admin/lookbook.php)
 */
final readonly class SaveLookbookYearTitle
{
    public function handle(LookbookYearTitlePayload $payload): ContentActionResult
    {
        $this->save($payload->year, $payload->yearTitle);

        return ContentActionResult::success("Year title for {$payload->year} saved.");
    }

    /** INSERT … ON DUPLICATE KEY UPDATE title. */
    public function save(int $year, string $title): void
    {
        $title = trim($title);
        DB::table('lookbook_year_titles')->upsert(
            [['year' => $year, 'title' => $title !== '' ? $title : null]],
            ['year'],
            ['title'],
        );
    }
}
